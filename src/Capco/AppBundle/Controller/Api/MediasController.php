<?php

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\Antivirus\AntivirusScanner;
use Capco\AppBundle\Exception\VocalContributionUploadException;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Service\PrivateMediaUpload;
use Capco\AppBundle\Service\VocalContributionUploadService;
use Capco\AppBundle\Twig\MediaExtension;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class MediasController extends AbstractController
{
    final public const NO_MEDIA_FOUND = 'NO_MEDIA_FOUND';
    final public const VIRUS_DETECTED = 'VIRUS_DETECTED';

    public function __construct(
        private readonly MediaManager $mediaManager,
        private readonly MediaExtension $mediaExtension,
        private readonly AntivirusScanner $antivirusScanner,
        private readonly VocalContributionUploadService $vocalContributionUploadService,
        private readonly PrivateMediaUpload $privateUpload
    ) {}

    /**
     * @Route("/voice-messages", name="get_voice_message_csrf_token", methods={"GET"}, options={"i18n" = false})
     */
    public function getVoiceMessageCsrfToken(CsrfTokenManagerInterface $csrfTokenManager): JsonResponse
    {
        return $this->json(
            data: ['csrfToken' => $csrfTokenManager->getToken(tokenId: 'voice_message')->getValue()],
            status: Response::HTTP_OK,
            headers: ['Cache-Control' => 'private, no-store']
        );
    }

    /**
     * @Route("/voice-messages", name="upload_voice_message", methods={"POST"}, options={"i18n" = false})
     */
    public function postVoiceMessageAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid(id: 'voice_message', token: $request->headers->get(key: 'X-CSRF-Token'))) {
            return $this->json(data: ['errorCode' => 'INVALID_CSRF_TOKEN'], status: Response::HTTP_FORBIDDEN);
        }

        $file = $request->files->get(key: 'file');
        if (!$file instanceof UploadedFile) {
            return $this->json(data: ['errorCode' => 'INVALID_VOICE_MESSAGE'], status: Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();

        try {
            $contribution = $this->vocalContributionUploadService->upload(
                file: $file,
                user: $user,
                participantToken: $request->request->get(key: 'participantToken') ?? $request->cookies->get(key: 'CapcoParticipant')
            );
        } catch (VocalContributionUploadException $exception) {
            return $this->json(data: ['errorCode' => $exception->errorCode], status: $exception->statusCode);
        }

        $payload = [
            'vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: $contribution->getId()),
        ];
        if (null === $user && null !== $contribution->getParticipant()) {
            $payload['participantToken'] = $contribution->getParticipant()->getToken();
        }

        return $this->json(data: $payload, status: Response::HTTP_CREATED);
    }

    /**
     * @Route("/files", name="upload_files", options={"i18n" = false})
     */
    public function postMediaAction(Request $request): JsonResponse
    {
        try {
            $uploadedFile = $this->getFile(request: $request);
        } catch (\RuntimeException $exception) {
            return $this->json(data: ['errorCode' => $exception->getMessage()], status: Response::HTTP_BAD_REQUEST);
        }

        $scanResult = $this->antivirusScanner->scanAndDeleteIfInfected(filePath: $uploadedFile->getPathname());
        if ($scanResult->isInfected()) {
            return $this->json(data: ['errorCode' => self::VIRUS_DETECTED], status: 400);
        }

        $private = $this->privateUpload->isPrivate(questionId: $request->request->get(key: 'questionId'));
        $media = $this->mediaManager->createFileFromUploadedFile(file: $uploadedFile, private: $private);
        if ($private) {
            $this->privateUpload->remember(media: $media);
        }

        return $this->json(
            data: [
                'name' => $media->getName(),
                'id' => $media->getId(),
                'size' => $this->mediaManager::formatBytes(bytes: $media->getSize()),
                'url' => $request->getUriForPath(path: '/media')
                    . $this->mediaExtension->getMediaUrl(media: $media, format: 'reference'),
                'type' => $media->getContentType(),
            ],
            status: 201
        );
    }

    /**
     * @Route("/files/ckeditor", name="upload_files_ckeditor", options={"i18n" = false})
     */
    public function ckEditorUpload(Request $request): Response
    {
        try {
            $uploadedFile = $this->getFile(request: $request);
        } catch (\RuntimeException $exception) {
            return $this->json(data: ['errorCode' => $exception->getMessage()], status: Response::HTTP_BAD_REQUEST);
        }

        $scanResult = $this->antivirusScanner->scanAndDeleteIfInfected(filePath: $uploadedFile->getPathname());
        if ($scanResult->isInfected()) {
            return $this->json(data: ['errorCode' => self::VIRUS_DETECTED], status: 400);
        }

        $private = $this->privateUpload->isPrivate(questionId: $request->request->get(key: 'questionId'));
        $media = $this->mediaManager->createFileFromUploadedFile(file: $uploadedFile, private: $private);
        if ($private) {
            $this->privateUpload->remember(media: $media);
        }

        $response = $this->render(view: '@CapcoApp/MediaAdmin/upload.html.twig', parameters: [
            'object' => $media,
        ]);
        $response->headers->set(key: 'content-type', values: 'text/html');

        return $response;
    }

    private function getFile(Request $request)
    {
        $uploadedFile = $request->files->get(key: 'file') ?? $request->files->get(key: 'upload');

        if (!$uploadedFile) {
            throw new \RuntimeException(message: self::NO_MEDIA_FOUND);
        }

        $this->mediaManager->validateUploadedFile(file: $uploadedFile);

        return $uploadedFile;
    }
}
