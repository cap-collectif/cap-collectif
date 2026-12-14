<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Service\MediaAccessResolver;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class MediaExtension extends AbstractExtension
{
    public function __construct(
        private readonly MediaProvider $mediaProvider,
        private readonly string $routerRequestContextHost,
        private readonly MediaAccessResolver $mediaAccess,
        private ?string $assetsHost = null
    ) {}

    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'media_public_url', callable: $this->getMediaUrl(...))];
    }

    public function getMediaUrl(?Media $media, string $format): string
    {
        if (null === $media) {
            return '';
        }

        return $this->generatePublicUrlForProvider(media: $media, format: $format);
    }

    private function generatePublicUrlForProvider(Media $media, string $format): string
    {
        return $this->assetsHost && !$this->mediaAccess->isPrivate(media: $media)
            ? str_replace(
                search: $this->routerRequestContextHost,
                replace: $this->assetsHost,
                subject: $this->mediaProvider->generatePublicUrl(media: $media, format: $format)
            )
            : $this->mediaProvider->generatePublicUrl(media: $media, format: $format);
    }
}
