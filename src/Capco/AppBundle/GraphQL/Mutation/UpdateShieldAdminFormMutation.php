<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\SiteImageRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\ParametersRuntime;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateShieldAdminFormMutation implements MutationInterface
{
    use MutationTrait;

    final public const SHIELD_MODE_TOGGLE_KEY = 'shield_mode';
    final public const SHIELD_INTRODUCTION_PARAMETER_KEY = 'shield.introduction';
    final public const SHIELD_IMAGE_PARAMETER_KEY = 'image.shield';

    public function __construct(
        private readonly RedisCache $cache,
        private readonly SiteImageRepository $siteImageRepository,
        private readonly EntityManagerInterface $em,
        private readonly MediaRepository $mediaRepository,
        private readonly SiteParameterRepository $siteParameterRepository,
        private readonly Manager $toggleManager,
        private readonly UpdateSiteParameterMutation $updateSiteParameterMutation
    ) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $media = $this->updateMedia(input: $input);
        $shieldMode = $this->updateShieldMode(input: $input);
        $introduction = $this->updateIntroduction(input: $input);

        $this->em->flush();

        $translations = [];
        foreach ($introduction->getTranslations() as $translation) {
            $translations[] = [
                'locale' => $translation->getLocale(),
                'introduction' => $translation->getValue(),
            ];
        }

        return [
            'shieldAdminForm' => [
                'media' => $media,
                'shieldMode' => $shieldMode,
                'introduction' => $introduction->getValue(),
                'translations' => $translations,
            ],
        ];
    }

    private function updateIntroduction(Argument $input): SiteParameter
    {
        $parameter = $this->siteParameterRepository->findOneBy(criteria: [
            'keyname' => self::SHIELD_INTRODUCTION_PARAMETER_KEY,
        ]);
        $newTranslations = $input->offsetGet(offset: 'translations') ?? [];
        foreach ($newTranslations as $newTranslation) {
            $this->updateIntroductionTranslation(
                parameter: $parameter,
                translation: $newTranslation['introduction'],
                locale: $newTranslation['locale']
            );
        }
        $this->cleanOldTranslations(parameter: $parameter, newTranslations: $newTranslations);
        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $parameter);

        return $parameter;
    }

    private function cleanOldTranslations(SiteParameter $parameter, array $newTranslations): void
    {
        foreach ($parameter->getTranslations() as $oldTranslation) {
            foreach ($newTranslations as $newTranslation) {
                if ($oldTranslation->getLocale() === $newTranslation['locale']) {
                    return;
                }
            }
            $parameter->getTranslations()->removeElement(element: $oldTranslation);
        }
    }

    private function updateIntroductionTranslation(
        SiteParameter $parameter,
        ?string $translation,
        string $locale
    ): SiteParameter {
        foreach ($parameter->getTranslations() as $oldTranslation) {
            if ($oldTranslation->getLocale() === $locale) {
                $oldTranslation->setValue($translation);

                return $parameter;
            }
        }

        $oldTranslation = $this->em
            ->getRepository(SiteParameterTranslation::class)
            ->findOneBy(criteria: ['translatable' => $parameter, 'locale' => $locale])
        ;
        if ($oldTranslation) {
            $oldTranslation->setValue(value: $translation);
            $parameter->addTranslation(translation: $oldTranslation);
        } else {
            $newTranslation = (new SiteParameterTranslation())
                ->setTranslatable(translatable: $parameter)
                ->setLocale(locale: $locale)
                ->setValue(value: $translation)
            ;
            $parameter->addTranslation(translation: $newTranslation);
            $this->em->persist($newTranslation);
            $this->cache->deleteItem(key: ParametersRuntime::CACHE_KEY . $locale);
        }

        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $parameter);

        return $parameter;
    }

    private function updateMedia(Argument $input): ?Media
    {
        $siteImage = $this->siteImageRepository->findOneBy(criteria: [
            'keyname' => self::SHIELD_IMAGE_PARAMETER_KEY,
        ]);

        if (!$siteImage) {
            throw new UserError(message: 'Media not found!');
        }
        $mediaId = $input->offsetGet(offset: 'mediaId');

        /** * @var Media $media | null  */
        $media = $mediaId ? $this->mediaRepository->find(id: $mediaId) : null;
        $siteImage->setMedia(media: $media);
        $siteImage->setIsEnabled(isEnabled: null !== $media);

        $cacheDriver = $this->em->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: SiteImageRepository::getValuesIfEnabledCacheKey());

        return $media;
    }

    private function updateShieldMode(Argument $input): bool
    {
        if ($this->toggleManager->exists(name: self::SHIELD_MODE_TOGGLE_KEY)) {
            $this->toggleManager->set(
                name: self::SHIELD_MODE_TOGGLE_KEY,
                value: $input->offsetGet(offset: 'shieldMode')
            );
        }

        return $input->offsetGet(offset: 'shieldMode');
    }
}
