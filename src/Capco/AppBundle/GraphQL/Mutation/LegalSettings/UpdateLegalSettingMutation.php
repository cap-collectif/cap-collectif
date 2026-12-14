<?php

namespace Capco\AppBundle\GraphQL\Mutation\LegalSettings;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateLegalSettingMutation implements MutationInterface
{
    use MutationTrait;

    final public const LEGAL_PARAMETER_NOT_FOUND = 'LEGAL_PARAMETER_NOT_FOUND';
    final public const INVALID_VALUE = 'INVALID_VALUE';
    final public const CATEGORY = 'pages.legal';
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
     * @return array{siteParameter?: SiteParameter, errorCode?: string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        try {
            $siteParameter = $this->getSiteParameter(input: $input);
            $valuesByLocale = $this->resolveValuesByLocale(
                siteParameter: $siteParameter,
                translations: (array) ($input->offsetGet(offset: 'translations') ?? [])
            );
            foreach ($valuesByLocale as $value) {
                self::checkValue(siteParameter: $siteParameter, value: $value);
            }
            $siteParameter->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'));
            foreach ($valuesByLocale as $locale => $value) {
                $this->updateValue(siteParameter: $siteParameter, value: $value, locale: $locale);
            }
            $this->entityManager->flush();
            // The current request may have loaded translations for only one locale. Refreshing makes the
            // mutation payload expose every stored translation.
            $this->entityManager->refresh($siteParameter);
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        // The edited locale can differ from the viewer locale.
        foreach (array_keys(array: $valuesByLocale) as $locale) {
            $this->updateSiteParameterMutation->invalidateCache(siteParameter: $siteParameter, locale: $locale);
        }

        return ['siteParameter' => $siteParameter];
    }

    private function getSiteParameter(Argument $input): SiteParameter
    {
        $siteParameter = $this->repository->find(id: $input->offsetGet(offset: 'id'));

        if (!$siteParameter instanceof SiteParameter || self::CATEGORY !== $siteParameter->getCategory()) {
            throw new UserError(message: self::LEGAL_PARAMETER_NOT_FOUND);
        }

        return $siteParameter;
    }

    /**
     * @param array<int, array{locale: string, value: string}> $translations
     *
     * @return array<string, string>
     */
    private function resolveValuesByLocale(SiteParameter $siteParameter, array $translations): array
    {
        $valuesByLocale = [];
        foreach ($translations as $translation) {
            $valuesByLocale[(string) $translation['locale']] = (string) $translation['value'];
        }

        if ([] === $valuesByLocale || ($siteParameter->isTranslatable() && $this->toggleManager->isActive(name: Manager::multilangue))) {
            return $valuesByLocale;
        }

        $defaultLocale = $this->localeRepository->getDefaultCode();

        return [$defaultLocale => $valuesByLocale[$defaultLocale] ?? array_values(array: $valuesByLocale)[0]];
    }

    private static function checkValue(SiteParameter $siteParameter, string $value): void
    {
        if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit(text: $value) || (int) $value <= 0)) {
            throw new UserError(message: self::INVALID_VALUE);
        }

        if ($siteParameter->isSocialNetworkDescription() && mb_strlen(string: $value) > self::META_DESCRIPTION_MAX_LENGTH) {
            throw new UserError(message: self::INVALID_VALUE);
        }
    }

    // Query translations directly: a partially loaded Doctrine collection can otherwise insert duplicates.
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
            if ($translation) {
                $this->entityManager->remove($translation);
            }

            return;
        }

        if ($translation) {
            $translation->setValue(value: $value);

            return;
        }

        $this->entityManager->persist(
            (new SiteParameterTranslation())->setTranslatable(translatable: $siteParameter)->setLocale(locale: $locale)->setValue(value: $value)
        );
    }
}
