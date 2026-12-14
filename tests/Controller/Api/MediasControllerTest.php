<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Antivirus\AntivirusScanner;
use Capco\AppBundle\Controller\Api\MediasController;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Service\PrivateMediaUpload;
use Capco\AppBundle\Service\VocalContributionUploadService;
use Capco\AppBundle\Twig\MediaExtension;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Calls the controller action directly instead of uploading the malicious file through HTTP.
 */
class MediasControllerTest extends KernelTestCase
{
    /**
     * @dataProvider maliciousHtmlFiles
     */
    public function testRejectsMaliciousHtmlUploads(string $filename): void
    {
        self::bootKernel();

        $mediaManager = static::getContainer()->get(id: MediaManager::class);
        \assert(assertion: $mediaManager instanceof MediaManager);

        $vocalContributionUploadService = static::getContainer()->get(id: VocalContributionUploadService::class);
        \assert(assertion: $vocalContributionUploadService instanceof VocalContributionUploadService);

        $controller = new MediasController(
            mediaManager: $mediaManager,
            mediaExtension: $this->createStub(MediaExtension::class),
            antivirusScanner: $this->createStub(AntivirusScanner::class),
            vocalContributionUploadService: $vocalContributionUploadService,
            privateUpload: $this->createStub(PrivateMediaUpload::class)
        );
        $controller->setContainer(container: static::getContainer());
        $file = new UploadedFile(
            path: __DIR__ . '/fixtures/' . $filename,
            originalName: $filename,
            mimeType: 'text/html',
            error: null,
            test: true
        );

        $response = $controller->postMediaAction(request: new Request(query: [], request: [], attributes: [], cookies: [], files: ['file' => $file]));

        self::assertSame(400, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"errorCode":"An error occured while validating uploaded file."}',
            (string) $response->getContent()
        );
    }

    public static function maliciousHtmlFiles(): \Generator
    {
        yield 'file without HTML extension' => ['stored_xss'];

        yield 'HTML file' => ['stored_xss.html'];
    }
}
