<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\SiteImage;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Mutation\UpdateShieldAdminFormMutation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\SiteImageRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Doctrine\Common\Cache\Cache;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;

class UpdateShieldAdminFormMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        RedisCache $cache,
        SiteImageRepository $siteImageRepository,
        EntityManagerInterface $em,
        MediaRepository $mediaRepository,
        SiteParameterRepository $siteParameterRepository,
        Manager $toggleManager,
        UpdateSiteParameterMutation $updateSiteParameterMutation
    ) {
        $this->beConstructedWith(
            $cache,
            $siteImageRepository,
            $em,
            $mediaRepository,
            $siteParameterRepository,
            $toggleManager,
            $updateSiteParameterMutation
        );
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(UpdateShieldAdminFormMutation::class);
    }

    public function it_update_shield(
        SiteImageRepository $siteImageRepository,
        SiteImage $siteImage,
        EntityManagerInterface $em,
        MediaRepository $mediaRepository,
        Media $media,
        SiteParameterRepository $siteParameterRepository,
        EntityRepository $siteParameterTranslationRepository,
        Manager $toggleManager,
        SiteParameter $currentIntroductionParameter,
        Arg $arguments,
        Cache $cacheDriver,
        Configuration $configuration
    ): void {
        $shieldMode = true;
        $introduction = '';
        $translations = [
            [
                'locale' => 'fr-FR',
                'introduction' => $introduction,
            ],
        ];
        $mediaId = 'image';

        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);
        $arguments->offsetGet(offset: 'mediaId')->willReturn($mediaId);
        $arguments->offsetGet(offset: 'shieldMode')->willReturn($shieldMode);
        $arguments->offsetGet(offset: 'translations')->willReturn($translations);
        $siteImage->getIsEnabled()->willReturn(true);
        $siteImage
            ->getKeyname()
            ->willReturn(UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY)
        ;

        $siteImageRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY,
            ])
            ->willReturn($siteImage)
        ;

        $media->getId()->willReturn($mediaId);
        $mediaRepository->find(id: $mediaId)->willReturn($media);
        $siteImage->setMedia(media: $media)->shouldBeCalled();
        $siteImage->setIsEnabled(isEnabled: null !== $media)->shouldBeCalled();
        $siteImage->getMedia()->willReturn($media);
        $siteImage->getIsEnabled()->willReturn(true);

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);
        $cacheDriver->delete(id: 'SiteImageRepository_getValuesIfEnabled_resultcache_');

        $toggleManager
            ->exists(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY)
            ->willReturn(true)
        ;
        $toggleManager
            ->set(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY, value: $shieldMode)
            ->shouldBeCalled()
        ;

        $oldFrenchTranslation = new SiteParameterTranslation();
        $oldFrenchTranslation->setLocale(locale: 'fr-FR');
        $oldFrenchTranslation->setValue(value: $introduction);
        $currentIntroductionParameter
            ->getTranslations()
            ->willReturn(new ArrayCollection(elements: [$oldFrenchTranslation]))
        ;
        $currentIntroductionParameter->getValue()->willReturn($introduction);
        $siteParameterRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_INTRODUCTION_PARAMETER_KEY,
            ])
            ->willReturn($currentIntroductionParameter)
        ;
        $siteParameterTranslationRepository
            ->findOneBy(criteria: ['translatable' => $currentIntroductionParameter, 'locale' => 'fr-FR'])
            ->willReturn(null)
        ;
        $em
            ->getRepository(SiteParameterTranslation::class)
            ->willReturn($siteParameterTranslationRepository)
        ;

        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments)->shouldBe([
            'shieldAdminForm' => compact('media', 'shieldMode', 'introduction', 'translations'),
        ]);
    }

    public function it_update_shield_image_disabled(
        SiteImageRepository $siteImageRepository,
        SiteImage $siteImage,
        EntityManagerInterface $em,
        MediaRepository $mediaRepository,
        SiteParameterRepository $siteParameterRepository,
        EntityRepository $siteParameterTranslationRepository,
        Manager $toggleManager,
        SiteParameter $currentIntroductionParameter,
        Arg $arguments,
        Cache $cacheDriver,
        Configuration $configuration
    ): void {
        $shieldMode = true;
        $introduction = '';
        $translations = [
            [
                'locale' => 'fr-FR',
                'introduction' => $introduction,
            ],
        ];
        $mediaId = null;

        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);

        $arguments->offsetGet(offset: 'mediaId')->willReturn($mediaId);
        $arguments->offsetGet(offset: 'shieldMode')->willReturn($shieldMode);
        $arguments->offsetGet(offset: 'translations')->willReturn($translations);
        $siteImage->getIsEnabled()->willReturn(true);
        $siteImage
            ->getKeyname()
            ->willReturn(UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY)
        ;

        $siteImageRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY,
            ])
            ->willReturn($siteImage)
        ;
        $media = null;
        $mediaRepository->find(id: 'image')->willReturn(null);
        $siteImage->setMedia(media: $media)->shouldBeCalled();
        $siteImage->setIsEnabled(isEnabled: null !== $media)->shouldBeCalled();
        $siteImage->getMedia()->willReturn($media);
        $siteImage->getIsEnabled()->willReturn(false);

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);
        $cacheDriver->delete(id: 'SiteImageRepository_getValuesIfEnabled_resultcache_');

        $toggleManager
            ->exists(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY)
            ->willReturn(true)
        ;
        $toggleManager
            ->set(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY, value: $shieldMode)
            ->shouldBeCalled()
        ;

        $oldFrenchTranslation = new SiteParameterTranslation();
        $oldFrenchTranslation->setLocale(locale: 'fr-FR');
        $oldFrenchTranslation->setValue(value: $introduction);
        $currentIntroductionParameter->getTranslations()->willReturn(new ArrayCollection(elements: [$oldFrenchTranslation]));
        $currentIntroductionParameter->getValue()->willReturn($introduction);
        $siteParameterRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_INTRODUCTION_PARAMETER_KEY,
            ])
            ->willReturn($currentIntroductionParameter)
        ;
        $siteParameterTranslationRepository
            ->findOneBy(criteria: ['translatable' => $currentIntroductionParameter, 'locale' => 'fr-FR'])
            ->willReturn(null)
        ;
        $em
            ->getRepository(SiteParameterTranslation::class)
            ->willReturn($siteParameterTranslationRepository)
        ;

        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments)->shouldBe([
            'shieldAdminForm' => compact('media', 'shieldMode', 'introduction', 'translations'),
        ]);
    }

    public function it_update_introduction(
        SiteImageRepository $siteImageRepository,
        SiteImage $siteImage,
        EntityManagerInterface $em,
        MediaRepository $mediaRepository,
        Media $media,
        SiteParameterRepository $siteParameterRepository,
        EntityRepository $siteParameterTranslationRepository,
        Manager $toggleManager,
        SiteParameter $currentIntroductionParameter,
        Arg $arguments,
        Cache $cacheDriver,
        Configuration $configuration
    ): void {
        $introduction = 'oui';
        $shieldMode = true;
        $translations = [
            [
                'locale' => 'fr-FR',
                'introduction' => $introduction,
            ],
            [
                'locale' => 'en-GB',
                'introduction' => 'yes',
            ],
        ];
        $mediaId = null;

        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);

        $arguments->offsetGet(offset: 'mediaId')->willReturn($mediaId);
        $arguments->offsetGet(offset: 'shieldMode')->willReturn($shieldMode);
        $arguments->offsetGet(offset: 'translations')->willReturn($translations);
        $siteImage->getIsEnabled()->willReturn(true);
        $siteImage
            ->getKeyname()
            ->willReturn(UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY)
        ;

        $siteImageRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_IMAGE_PARAMETER_KEY,
            ])
            ->willReturn($siteImage)
        ;
        $media = null;
        $mediaRepository->find(id: 'image')->willReturn(null);
        $siteImage->setMedia(media: $media)->shouldBeCalled();
        $siteImage->setIsEnabled(isEnabled: null !== $media)->shouldBeCalled();
        $siteImage->getMedia()->willReturn($media);
        $siteImage->getIsEnabled()->willReturn(false);

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);
        $cacheDriver->delete(id: 'SiteImageRepository_getValuesIfEnabled_resultcache_');

        $toggleManager
            ->exists(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY)
            ->willReturn(true)
        ;
        $toggleManager
            ->set(name: UpdateShieldAdminFormMutation::SHIELD_MODE_TOGGLE_KEY, value: $shieldMode)
            ->shouldBeCalled()
        ;

        $frenchTranslation = new SiteParameterTranslation();
        $frenchTranslation->setLocale(locale: 'fr-FR');
        $frenchTranslation->setValue(value: 'oui');
        $englishTranslation = new SiteParameterTranslation();
        $englishTranslation->setLocale(locale: 'en-GB');
        $englishTranslation->setValue(value: 'yes');
        $currentIntroductionParameter
            ->getTranslations()
            ->willReturn(new ArrayCollection(elements: [$frenchTranslation, $englishTranslation]))
        ;
        $currentIntroductionParameter->getValue()->willReturn($introduction);
        $currentIntroductionParameter
            ->getKeyname()
            ->willReturn(UpdateShieldAdminFormMutation::SHIELD_INTRODUCTION_PARAMETER_KEY)
        ;
        $siteParameterRepository
            ->findOneBy(criteria: [
                'keyname' => UpdateShieldAdminFormMutation::SHIELD_INTRODUCTION_PARAMETER_KEY,
            ])
            ->willReturn($currentIntroductionParameter)
        ;
        $siteParameterTranslationRepository
            ->findOneBy(criteria: ['translatable' => $currentIntroductionParameter, 'locale' => 'fr-FR'])
            ->willReturn(null)
        ;
        $em
            ->getRepository(SiteParameterTranslation::class)
            ->willReturn($siteParameterTranslationRepository)
        ;

        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments)->shouldBe([
            'shieldAdminForm' => compact('media', 'shieldMode', 'introduction', 'translations'),
        ]);
    }
}
