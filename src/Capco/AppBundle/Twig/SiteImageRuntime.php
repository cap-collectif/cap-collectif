<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\SiteImageRepository;
use Capco\AppBundle\SiteImage\Resolver;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Extension\RuntimeExtensionInterface;

class SiteImageRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        protected Resolver $resolver,
        private readonly SiteImageRepository $repository,
        private readonly ContainerInterface $container,
        private readonly MediaProvider $mediaProvider
    ) {}

    public function getAppLogoUrl(): ?string
    {
        $logo = $this->repository->getAppLogo();

        if (!$logo) {
            return null;
        }

        $media = $logo->getMedia();

        if (!$media) {
            return null;
        }

        /** @var string $routerRequestContextHost */
        $routerRequestContextHost = $this->container->getParameter(name: 'router.request_context.host');

        /** @var null|string $assetsHost */
        $assetsHost = $this->container->getParameter(name: 'assets_host');

        return $assetsHost
            ? str_replace(
                search: $routerRequestContextHost,
                replace: $assetsHost,
                subject: $this->mediaProvider->generatePublicUrl(media: $media, format: 'default_logo')
            )
            : $this->mediaProvider->generatePublicUrl(media: $media, format: 'default_logo');
    }

    public function getSiteImageMedia($key): ?Media
    {
        return $this->resolver->getMedia(key: $key);
    }
}
