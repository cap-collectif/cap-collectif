<?php

declare(strict_types=1);

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Provider\AllowedExtensions;
use Capco\AppBundle\Service\PrivateMediaUpload;
use Capco\AppBundle\Validator\Constraints\MaxFolderSize;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use TusPhp\Events\TusEvent;
use TusPhp\Events\UploadComplete;
use TusPhp\Events\UploadCreated;
use TusPhp\Tus\Server;

class TusUploadController extends AbstractController
{
    public function __construct(
        private readonly int $tusMediaSizeLimit,
        private readonly PrivateMediaUpload $privateUpload
    ) {}

    /**
     * @Route("/tus-upload/", name="tus_upload_post", options={"i18n" = false}, methods={"PATCH", "HEAD", "POST"})
     * @Route("/tus-upload/{token?}", name="tus_upload", requirements={"token"=".+"}, options={"i18n" = false}, methods={"PATCH", "HEAD", "POST", "GET"})
     */
    public function server(
        Server $server,
        MediaManager $mediaManager,
        EntityManagerInterface $em,
        Filesystem $filesystem,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ): BinaryFileResponse|Response {
        $user = $this->getUser();
        if (!$user?->hasBackOfficeAccess()) {
            throw new AccessDeniedException();
        }

        $server->setMaxUploadSize(uploadSize: $this->tusMediaSizeLimit);

        $server->event()->addListener(eventName: UploadCreated::NAME, listener: function (TusEvent $event) use ($validator, $logger) {
            $file = $event->getFile();
            $metadata = $file->details()['metadata'] ?? [];
            $this->privateUpload->isPrivate(questionId: $metadata['questionId'] ?? null);

            try {
                MediaManager::assertMimeTypeIsAllowed(mimeType: $metadata['filetype'] ?? null, allowedMimeTypes: AllowedExtensions::ALLOWED_MIMETYPES_WITH_ARCHIVES);
            } catch (\RuntimeException $exception) {
                throw new BadRequestHttpException(message: $exception->getMessage(), previous: $exception);
            }

            $violations = $validator->validate(value: $file, constraints: [
                new MaxFolderSize(),
            ]);

            $violationsCount = $violations->count();

            if (0 < $violationsCount) {
                $logger->error(
                    message: 'An error occured while uploading the file',
                    context: [
                        'method' => __METHOD__,
                        'file-path' => $file->getFilePath(),
                        'violations' => $violations,
                    ]
                );

                exit;
            }
        });

        $server->event()->addListener(eventName: UploadComplete::NAME, listener: function (TusEvent $event) use ($mediaManager, $em, $filesystem, $server) {
            $file = $event->getFile();
            $path = $file->getFilePath();
            $name = $file->getName();
            $mimeType = is_file(filename: $path) ? mime_content_type(filename: $path) : null;

            try {
                MediaManager::assertMimeTypeIsAllowed(mimeType: false !== $mimeType ? $mimeType : null, allowedMimeTypes: AllowedExtensions::ALLOWED_MIMETYPES_WITH_ARCHIVES);
            } catch (\RuntimeException $exception) {
                $filesystem->remove(files: $path);

                throw new BadRequestHttpException(message: $exception->getMessage(), previous: $exception);
            }

            $media = $mediaManager->createImageFromPath(path: $path, mediaName: $name, createFile: false);
            $private = $this->privateUpload->isPrivate(questionId: $file->details()['metadata']['questionId'] ?? null);
            if ($private) {
                $media->setMetadataValue(name: 'private_attachment', value: '1');
            }
            $em->persist($media);
            $em->flush();
            if ($private) {
                $this->privateUpload->remember(media: $media);
            }

            $providerReference = $media->getProviderReference();
            $headers['File-URL'] = "/media/default/0001/01/{$providerReference}";
            $event->getResponse()->setHeaders(headers: $headers);

            $uploadDir = $server->getUploadDir();
            $filesystem->rename(origin: $path, target: "{$uploadDir}/{$providerReference}");
        });

        return $server->serve();
    }
}
