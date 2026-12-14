<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\Processor;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Doctrine\ORM\EntityManagerInterface;
use Fidry\AliceDataFixtures\ProcessorInterface;
use Liip\ImagineBundle\Service\FilterService;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Process\Process;

/**
 * This processor generate our medias with liip, to display in development
 * images on the first page load and not the second.
 */
class MediaProcessor implements ProcessorInterface
{
    // TODO: Please investigate why this is slow since SF4.
    final public const ENABLE_PROCESSOR = true;
    private array $referenceMap = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FilterService $filterService,
        private readonly MediaProvider $mediaProvider,
        private readonly string $projectDir
    ) {}

    public function preProcess(string $id, $object): void
    {
        if ($object instanceof Media) {
            $this->referenceMap[$id] = $object->getProviderReference();

            $object->setContext(context: 'default');

            $object->setBinaryContentPath(
                binaryContentPath: $this->projectDir . '/fixtures/files/' . $object->getBinaryContentPath()
            );

            $binaryContent = new File(path: $object->getBinaryContentPath());
            $object->setContentType(contentType: $binaryContent->getMimeType());
            $object->setSize(size: $binaryContent->getSize());
            $object->setBinaryContent(binaryContent: $binaryContent);
            $object->setEnabled(enabled: true);
            $object->setProviderName(providerName: MediaProvider::class);
            $object->setProviderReference(
                providerReference: $object->getProviderReference() ?: $this->mediaProvider->generateName(media: $object)
            );

            $this->mediaProvider->writeBinaryContentInFile(media: $object);
            if ($object->isImage()) {
                $this->generateFormats(media: $object);
            }
        }
    }

    /**
     * @param mixed $object
     */
    public function postProcess(string $id, $object): void
    {
        if (!self::ENABLE_PROCESSOR) {
            return;
        }
        if ($object instanceof Media) {
            $newProviderReference = $this->referenceMap[$id];
            if (
                !empty($newProviderReference)
                && $newProviderReference !== $object->getProviderReference()
            ) {
                Process::fromShellCommandline(
                    command: 'mv /var/www/public/media/default/0001/01/'
                        . $object->getProviderReference()
                        . ' /var/www/public/media/default/0001/01/'
                        . $newProviderReference
                )->mustRun();

                // Restore providerReference in fixtures
                $object->setProviderReference(providerReference: $newProviderReference);
                if ($object->isImage()) {
                    $this->generateFormats(media: $object);
                }

                // Flush new provider reference
                $this->em->flush();
            }
        }
    }

    // Let's generate cache for images in all formats, to avoid "/resolve" in first URL generation
    protected function generateFormats(Media $media): void
    {
        foreach (['default_logo', 'default_avatar', 'default_project'] as $format) {
            if ('svg' === pathinfo(path: (string) $media->getProviderReference())['extension']) {
                continue;
            }
            $this->filterService->getUrlOfFilteredImage(
                path: 'default/0001/01/' . $media->getProviderReference(),
                filter: $format
            );
        }
    }
}
