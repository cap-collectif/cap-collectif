<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Controller\Api\MediasController;
use Capco\AppBundle\Exception\UploadedFileException;
use Capco\AppBundle\Manager\MediaManager;
use Capco\UserBundle\Entity\User;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MediaAdminController extends CRUDController
{
    final public const INPUT_NAME = 'binaryContent';

    public function __construct(
        private readonly MediaManager $mediaManager,
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
    ) {
        parent::__construct(breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    /**
     * @todo used to override the sonata creation route in sonata admin pages
     * @todo use /api/files instead when possible
     */
    public function createAction(?Request $request = null): Response
    {
        /** * @var User $viewer  */
        $viewer = $this->getUser();
        if ($viewer->isOnlyUser() && null === $viewer->getOrganization()) {
            throw $this->createAccessDeniedException();
        }

        $errors = null;

        if ($request->isMethod(method: Request::METHOD_POST)) {
            try {
                $newMedia = $this->mediaManager->createFileFromUploadedFile(
                    file: $this->getUploadedFile(request: $request)
                );

                return new JsonResponse(data: [
                    'result' => 'ok',
                    'objectId' => $newMedia->getId(),
                    'objectName' => $newMedia->getName(),
                ]);
            } catch (UploadedFileException $exception) {
                $errors = $exception->getMessage();
            }
        }

        return $this->render(view: '@CapcoAdmin/Media/create.html.twig', parameters: [
            'errors' => $errors,
        ]);
    }

    private function getUploadedFile(Request $request): UploadedFile
    {
        $uploadedFile = $request->files->get(key: self::INPUT_NAME);
        if (null === $uploadedFile) {
            throw new UploadedFileException(message: MediasController::NO_MEDIA_FOUND);
        }

        $this->mediaManager->validateUploadedFile(file: $uploadedFile);

        return $uploadedFile;
    }
}
