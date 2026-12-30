<?php

namespace Capco\AppBundle\Helper;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Doctrine\ORM\EntityManagerInterface;

class MediaSizeRetriever
{
    public function __construct(
        private readonly MediaProvider $mediaProvider,
        private readonly EntityManagerInterface $em,
        private readonly string $mediaDirectory
    ) {}

    /**
     * @return array{width: ?int, height: ?int}
     */
    public function getSize(Media $media): array
    {
        if (!$media->isImage()) {
            return ['width' => null, 'height' => null];
        }

        $path = $this->mediaDirectory . $this->mediaProvider->generatePublicUrl(media: $media, format: 'reference');
        if (!is_file(filename: $path) || !is_readable(filename: $path)) {
            return ['width' => null, 'height' => null];
        }

        if ($media->getWidth() > 0 && $media->getHeight() > 0) {
            return ['width' => $media->getWidth(), 'height' => $media->getHeight()];
        }

        try {
            $image = new \Imagick();
            $image->pingImage(filename: $path);
            $size = match ($image->getImageFormat()) {
                'GIF', 'WEBP' => $image->getImagePage(),
                default => $image->getImageGeometry(),
            };
        } catch (\ImagickException) {
            return ['width' => null, 'height' => null];
        }

        if ($size['width'] <= 0 || $size['height'] <= 0) {
            return ['width' => null, 'height' => null];
        }

        $media->setWidth(width: $size['width'])->setHeight(height: $size['height']);
        $this->em->flush();

        return ['width' => $size['width'], 'height' => $size['height']];
    }
}
