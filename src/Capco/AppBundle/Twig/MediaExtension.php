<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Service\MediaAccessResolver;
use Liip\ImagineBundle\Service\FilterService;
use Psr\Log\LoggerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class MediaExtension extends AbstractExtension
{
    private const VOTE_CONFIRMATION_CARD_FILTER = 'email_vote_confirmation_card';

    public function __construct(
        private readonly MediaProvider $mediaProvider,
        private readonly string $routerRequestContextHost,
        private readonly MediaAccessResolver $mediaAccess,
        private readonly FilterService $filterService,
        private readonly LoggerInterface $logger,
        private ?string $assetsHost = null
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'media_public_url', callable: $this->getMediaUrl(...)),
            new TwigFunction(name: 'vote_confirmation_image_url', callable: $this->getVoteConfirmationImageUrl(...)),
        ];
    }

    public function getMediaUrl(?Media $media, string $format): string
    {
        if (null === $media) {
            return '';
        }

        return $this->generatePublicUrlForProvider(media: $media, format: $format);
    }

    public function getVoteConfirmationImageUrl(?Media $media): ?string
    {
        if (null === $media || $this->mediaAccess->isPrivate(media: $media)) {
            return null;
        }

        try {
            if (!$this->mediaProvider->hasOriginal(media: $media)) {
                return null;
            }

            $path = $this->mediaProvider->generatePublicUrl(media: $media, format: 'reference');

            return $this->useAssetsHost(url: $this->filterService->getUrlOfFilteredImage(path: $path, filter: self::VOTE_CONFIRMATION_CARD_FILTER));
        } catch (\Exception $exception) {
            $this->logger->warning(message: 'Could not prepare the vote confirmation image.', context: [
                'mediaId' => $media->getId(),
                'exception' => $exception,
            ]);

            return null;
        }
    }

    private function generatePublicUrlForProvider(Media $media, string $format): string
    {
        $url = $this->mediaProvider->generatePublicUrl(media: $media, format: $format);

        return $this->assetsHost && !$this->mediaAccess->isPrivate(media: $media)
            ? $this->useAssetsHost(url: $url)
            : $url;
    }

    private function useAssetsHost(string $url): string
    {
        return $this->assetsHost
            ? str_replace(
                search: $this->routerRequestContextHost,
                replace: $this->assetsHost,
                subject: $url
            )
            : $url;
    }
}
