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
        $this->formatInput(input: $input);

        try {
            $updates = [];
            foreach ((array) ($input->offsetGet(offset: 'settings') ?? []) as $setting) {
                $siteParameter = $this->getSiteParameter(id: (string) $setting['id']);
                $id = (string) $siteParameter->getId();
                if (isset($updates[$id])) {
                    throw new UserError(message: self::GLOBAL_PARAMETER_INVALID_VALUE);
                }

                $valuesByLocale = $this->resolveValuesByLocale(siteParameter: $siteParameter, translations: (array) ($setting['translations'] ?? []));
                foreach ($valuesByLocale as $value) {
                    self::checkValue(siteParameter: $siteParameter, value: $value);
                }
                $updates[$id] = [$siteParameter, (bool) $setting['isEnabled'], $valuesByLocale];
            }

            foreach ($updates as [$siteParameter, $isEnabled, $valuesByLocale]) {
                $siteParameter->setIsEnabled(isEnabled: $isEnabled);
                foreach ($valuesByLocale as $locale => $value) {
                    $this->updateValue(siteParameter: $siteParameter, value: $value, locale: $locale);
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
            foreach (array_keys(array: $valuesByLocale) as $locale) {
                $this->updateSiteParameterMutation->invalidateCache(siteParameter: $siteParameter, locale: $locale);
            }
        }

        $siteParameters = [];

        foreach (array_values(array: $updates) as $key => $update) {
            $siteParameters[$key] = $update[0];
        }

        return ['siteParameters' => $siteParameters];
    }

    private function getSiteParameter(string $id): SiteParameter
    {
        $siteParameter = $this->repository->find(id: $id);

        if (
            !$siteParameter instanceof SiteParameter
            || GlobalSettingsQueryResolver::CATEGORY !== $siteParameter->getCategory()
            || \in_array(needle: $siteParameter->getKeyname(), haystack: GlobalSettingsQueryResolver::EXCLUDED_KEYNAMES, strict: true)
        ) {
            throw new UserError(message: self::GLOBAL_PARAMETER_NOT_FOUND);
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

        if ($siteParameter->isTranslatable() && $this->toggleManager->isActive(name: Manager::multilangue)) {
            return $valuesByLocale;
        }

        // A non-translatable setting has a single value, and without the multilangue feature the platform
        // only exposes its default locale: the value is stored under that locale whatever locale was sent.
        $defaultLocale = $this->localeRepository->getDefaultCode();

        return [$defaultLocale => $valuesByLocale[$defaultLocale] ?? array_values(array: $valuesByLocale)[0]];
    }

    private static function checkValue(SiteParameter $siteParameter, string $value): void
    {
        // Same choices as the Sonata ChoiceType
        if (self::TIMEZONE_KEYNAME === $siteParameter->getKeyname() && !TimezoneChoices::isValidValue(value: $value)) {
            throw new UserError(message: self::GLOBAL_PARAMETER_INVALID_VALUE);
        }

        if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit(text: $value) || (int) $value <= 0)) {
            throw new UserError(message: self::GLOBAL_PARAMETER_INVALID_VALUE);
        }

        if ($siteParameter->isSocialNetworkDescription() && mb_strlen(string: $value) > self::META_DESCRIPTION_MAX_LENGTH) {
            throw new UserError(message: self::GLOBAL_PARAMETER_INVALID_VALUE);
        }
    }

    // Query SiteParameterTranslation directly instead of `SiteParameter::setValue($value, $locale)` +
    // `mergeNewTranslations()`: when the `translations` collection is only partially loaded in the identity map,
    // `translate()` misses the existing row of another locale and the flush hits the unique constraint.
    private function updateValue(SiteParameter $siteParameter, string $value, string $locale): void
    {
        if (!$siteParameter->isTranslatable()) {
            $siteParameter->setValue(value: $value);

            return;
        }

        $translation = $this->entityManager
            ->getRepository(SiteParameterTranslation::class)
            ->findOneBy(criteria: ['translatable' => $siteParameter, 'locale' => $locale])
        ;

        if ('' === trim(string: $value)) {
            // An emptied value removes the translation, as `mergeNewTranslations()` does
            if ($translation) {
                $this->entityManager->remove($translation);
            }

            return;
        }

        if ($translation) {
            $translation->setValue(value: $value);

            return;
        }

        $newTranslation = (new SiteParameterTranslation())
            ->setTranslatable(translatable: $siteParameter)
            ->setLocale(locale: $locale)
            ->setValue(value: $value)
        ;
        $this->entityManager->persist($newTranslation);
    }
}
