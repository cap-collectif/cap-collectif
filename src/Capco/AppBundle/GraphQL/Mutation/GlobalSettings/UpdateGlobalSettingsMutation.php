<?php

namespace Capco\AppBundle\GraphQL\Mutation\GlobalSettings;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalSettings\GlobalSettingsQueryResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\SiteParameter\TimezoneChoices;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

/**
 * Saves the whole global settings form at once: every setting is validated before anything is written.
 */
class UpdateGlobalSettingsMutation implements MutationInterface
{
    use MutationTrait;

    final public const GLOBAL_PARAMETER_NOT_FOUND = 'GLOBAL_PARAMETER_NOT_FOUND';
    final public const GLOBAL_PARAMETER_INVALID_VALUE = 'GLOBAL_PARAMETER_INVALID_VALUE';
    final public const TIMEZONE_KEYNAME = 'global.timezone';
    // Same limit as the LessThanIfMetaDescription constraint on SiteParameter
    private const META_DESCRIPTION_MAX_LENGTH = 160;

    public function __construct(
        private readonly SiteParameterRepository $repository,
        private readonly LocaleRepository $localeRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UpdateSiteParameterMutation $updateSiteParameterMutation,
        private readonly Manager $toggleManager
    ) {}

    /**
     * @return array{siteParameters?: array<int, SiteParameter>, errorCode?: string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput($input);

        try {
            $updates = [];
            foreach ((array) ($input->offsetGet('settings') ?? []) as $setting) {
                $siteParameter = $this->getSiteParameter((string) $setting['id']);
                $id = (string) $siteParameter->getId();
                if (isset($updates[$id])) {
                    throw new UserError(self::GLOBAL_PARAMETER_INVALID_VALUE);
                }

                $valuesByLocale = $this->resolveValuesByLocale($siteParameter, (array) ($setting['translations'] ?? []));
                foreach ($valuesByLocale as $value) {
                    self::checkValue($siteParameter, $value);
                }
                $updates[$id] = [$siteParameter, (bool) $setting['isEnabled'], $valuesByLocale];
            }

            foreach ($updates as [$siteParameter, $isEnabled, $valuesByLocale]) {
                $siteParameter->setIsEnabled($isEnabled);
                foreach ($valuesByLocale as $locale => $value) {
                    $this->updateValue($siteParameter, $value, $locale);
                }
            }
            $this->entityManager->flush();
            // Earlier in the same request, site parameters may have been loaded with their translations
            // fetch-joined on the current locale only (see SiteParameterRepository::getValues()), which leaves a
            // partially initialized `translations` collection in the identity map. Refreshing discards it so the
            // payload exposes every translation as it is now stored.
            foreach ($updates as [$siteParameter]) {
                $this->entityManager->refresh($siteParameter);
            }
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        // Invalidate the cache of every locale that was actually edited, not the viewer's own locale.
        foreach ($updates as [$siteParameter, , $valuesByLocale]) {
            foreach (array_keys($valuesByLocale) as $locale) {
                $this->updateSiteParameterMutation->invalidateCache($siteParameter, $locale);
            }
        }

        return ['siteParameters' => array_map(static fn (array $update) => $update[0], array_values($updates))];
    }

    private function getSiteParameter(string $id): SiteParameter
    {
        $siteParameter = $this->repository->find($id);

        if (
            !$siteParameter instanceof SiteParameter
            || GlobalSettingsQueryResolver::CATEGORY !== $siteParameter->getCategory()
            || \in_array($siteParameter->getKeyname(), GlobalSettingsQueryResolver::EXCLUDED_KEYNAMES, true)
        ) {
            throw new UserError(self::GLOBAL_PARAMETER_NOT_FOUND);
        }

        return $siteParameter;
    }

    /**
     * @param array<int, array{locale: string, value: string}> $translations
     *
     * @return array<string, string> the values indexed by locale
     */
    private function resolveValuesByLocale(SiteParameter $siteParameter, array $translations): array
    {
        $valuesByLocale = [];
        foreach ($translations as $translation) {
            $valuesByLocale[(string) $translation['locale']] = (string) $translation['value'];
        }

        if ([] === $valuesByLocale) {
            return $valuesByLocale;
        }

        if ($siteParameter->isTranslatable() && $this->toggleManager->isActive(Manager::multilangue)) {
            return $valuesByLocale;
        }

        // A non-translatable setting has a single value, and without the multilangue feature the platform
        // only exposes its default locale: the value is stored under that locale whatever locale was sent.
        $defaultLocale = $this->localeRepository->getDefaultCode();

        return [$defaultLocale => $valuesByLocale[$defaultLocale] ?? array_values($valuesByLocale)[0]];
    }

    private static function checkValue(SiteParameter $siteParameter, string $value): void
    {
        // Same choices as the Sonata ChoiceType
        if (self::TIMEZONE_KEYNAME === $siteParameter->getKeyname() && !TimezoneChoices::isValidValue($value)) {
            throw new UserError(self::GLOBAL_PARAMETER_INVALID_VALUE);
        }

        if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit($value) || (int) $value <= 0)) {
            throw new UserError(self::GLOBAL_PARAMETER_INVALID_VALUE);
        }

        if ($siteParameter->isSocialNetworkDescription() && mb_strlen($value) > self::META_DESCRIPTION_MAX_LENGTH) {
            throw new UserError(self::GLOBAL_PARAMETER_INVALID_VALUE);
        }
    }

    // Query SiteParameterTranslation directly instead of `SiteParameter::setValue($value, $locale)` +
    // `mergeNewTranslations()`: when the `translations` collection is only partially loaded in the identity map,
    // `translate()` misses the existing row of another locale and the flush hits the unique constraint.
    private function updateValue(SiteParameter $siteParameter, string $value, string $locale): void
    {
        if (!$siteParameter->isTranslatable()) {
            $siteParameter->setValue($value);

            return;
        }

        $translation = $this->entityManager
            ->getRepository(SiteParameterTranslation::class)
            ->findOneBy(['translatable' => $siteParameter, 'locale' => $locale])
        ;

        if ('' === trim($value)) {
            // An emptied value removes the translation, as `mergeNewTranslations()` does
            if ($translation) {
                $this->entityManager->remove($translation);
            }

            return;
        }

        if ($translation) {
            $translation->setValue($value);

            return;
        }

        $newTranslation = (new SiteParameterTranslation())
            ->setTranslatable($siteParameter)
            ->setLocale($locale)
            ->setValue($value)
        ;
        $this->entityManager->persist($newTranslation);
    }
}
