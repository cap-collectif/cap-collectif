<?php

namespace Capco\AppBundle\Controller\Site;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MediaFileController extends AbstractController
{
    public function __construct(private readonly string $projectDir) {}

    public function __invoke(string $path): BinaryFileResponse
    {
        $root = realpath(path: $this->projectDir . '/public/media');
        $file = realpath(path: $root . '/' . $path);
        if (!$root || !$file || !str_starts_with(haystack: $file, needle: $root . '/') || !is_file(filename: $file)) {
            throw new NotFoundHttpException();
        }

        return new BinaryFileResponse(file: $file, status: 200, headers: ['Cache-Control' => 'private, no-store'], public: false, contentDisposition: null, autoEtag: false, autoLastModified: false);
    }
}
