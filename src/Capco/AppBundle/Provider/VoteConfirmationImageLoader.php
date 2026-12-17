<?php

declare(strict_types=1);

namespace Capco\AppBundle\Provider;

use Liip\ImagineBundle\Binary\BinaryInterface;
use Liip\ImagineBundle\Binary\Loader\FileSystemLoader;
use Liip\ImagineBundle\Binary\Loader\LoaderInterface;
use Liip\ImagineBundle\Exception\Binary\Loader\NotLoadableException;
use Liip\ImagineBundle\Model\Binary;
use Symfony\Component\Process\Process;

final class VoteConfirmationImageLoader implements LoaderInterface
{
    public function __construct(private readonly FileSystemLoader $sourceLoader) {}

    /** @param string $path */
    public function find($path): BinaryInterface
    {
        $source = $this->sourceLoader->find(path: $path);
        \assert(assertion: $source instanceof BinaryInterface);
        if ('image/svg+xml' !== $source->getMimeType()) {
            return $source;
        }

        $svg = $source->getContent();
        if (false === $svg) {
            throw new NotLoadableException(message: 'Could not read the SVG source.');
        }

        // The default ImageMagick SVG renderer drops masks used by the category illustrations.
        $process = new Process(
            command: ['rsvg-convert', '--width=480', '--height=320', '--keep-aspect-ratio'],
            input: $svg,
            timeout: 10,
        );
        $process->mustRun();

        return new Binary(content: $process->getOutput(), mimeType: 'image/png', format: 'png');
    }
}
