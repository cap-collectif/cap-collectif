<?php

namespace Capco\AppBundle\Manager;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\AllowedExtensions;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Validator\Constraints\MaxFolderSize;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class MediaManager
{
    public function __construct(
        private readonly string $mediaSizeLimit,
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaProvider $mediaProvider,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger
    ) {}

    public function createFileFromUploadedFile(
        UploadedFile $file,
        string $context = 'default',
        ?string $providerReference = null,
        ?string $authorName = null,
        bool $flush = true,
        bool $private = false
    ): Media {
        $name = $file->getClientOriginalName();
        $size = $file->getSize();
        $contentType = $file->getMimeType();

        $media = new Media();
        $media->setProviderName(providerName: MediaProvider::class);
        $media->setBinaryContent(binaryContent: $file);
        $media->setProviderReference(
            providerReference: $providerReference ?: $this->mediaProvider->generateName(media: $media)
        );
        if ($private) {
            $media->setMetadataValue(name: 'private_attachment', value: '1');
        }
        $media->setName(name: $name);
        $media->setAuthorName(authorName: $authorName);
        $media->setContentType(contentType: $contentType);
        $media->setSize(size: $size);
        $media->setContext(context: $context);
        $media->setEnabled(enabled: true);
        $this->entityManager->persist($media);
        $this->mediaProvider->writeBinaryContentInFile(media: $media);

        if ($flush) {
            $this->entityManager->flush();
        }

        return $media;
    }

    public function createImageFromPath(
        string $path,
        ?string $mediaName = null,
        bool $dryRun = false,
        string $context = 'default',
        ?bool $createFile = true
    ): Media {
        $media = new Media();
        $media->setProviderName(providerName: MediaProvider::class);
        $file = new File(path: $path);
        $media->setBinaryContent(binaryContent: $file);
        $media->setSize(size: $file->getSize());
        $media->setContentType(contentType: $file->getMimeType());
        $media->setContext(context: $context);
        $media->setEnabled(enabled: true);
        $media->setName(name: $mediaName);
        $media->setProviderReference(providerReference: $this->mediaProvider->generateName(media: $media));
        if (!$dryRun) {
            $this->entityManager->persist($media);
            if ($createFile) {
                $this->mediaProvider->writeBinaryContentInFile(media: $media);
            }
        }

        return $media;
    }

    /**
     * For security reasons, we have to check the file size, type and if it is infected by a virus.
     *
     * @param string[] $allowedMimeTypes
     */
    public function validateUploadedFile(
        UploadedFile $file,
        array $allowedMimeTypes = AllowedExtensions::ALLOWED_MIMETYPES,
        ?Constraint $folderSizeConstraint = null
    ): bool {
        $violations = $this->validator->validate(value: $file, constraints: [
            new FileConstraint(options: [
                'maxSize' => $this->mediaSizeLimit,
                'mimeTypes' => $allowedMimeTypes,
            ]),
            $folderSizeConstraint ?? new MaxFolderSize(),
        ]);

        $violationsCount = $violations->count();

        if (0 < $violationsCount) {
            $this->logger->error(
                message: 'An error occured while uploading the file',
                context: [
                    'method' => __METHOD__,
                    'file-myme-type' => $file->getMimeType(),
                    'file-size' => $file->getSize(),
                    'violations' => $violations,
                ]
            );

            throw new \RuntimeException(message: 'An error occured while validating uploaded file.');
        }

        return 0 === $violationsCount;
    }

    /**
     * @param string[] $allowedMimeTypes
     */
    public static function assertMimeTypeIsAllowed(?string $mimeType, array $allowedMimeTypes = AllowedExtensions::ALLOWED_MIMETYPES): void
    {
        $mimeType = strtolower(string: (string) $mimeType);

        if (!\in_array(needle: $mimeType, haystack: $allowedMimeTypes, strict: true)) {
            throw new \RuntimeException(message: 'INVALID_FILE_TYPE');
        }
    }

    public static function formatBytes(int $bytes): string
    {
        $units = ['O', 'Ko', 'Mo', 'Go', 'To'];
        $power = $bytes > 0 ? floor(num: log(num: $bytes, base: 1024)) : 0;

        return number_format(num: $bytes / 1024 ** $power, decimals: 1) . ' ' . $units[$power];
    }
}
