<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Exception\VocalContributionUploadException;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\VocalContributionDurationResolver;
use Capco\AppBundle\Service\VocalContributionUploadService;
use Capco\AppBundle\Toggle\Manager as ToggleManager;
use Capco\AppBundle\Validator\Constraints\MaxVocalFolderSize;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @internal
 *
 * @covers \Capco\AppBundle\Service\VocalContributionUploadService
 */
class VocalContributionUploadServiceTest extends TestCase
{
    /** @var string[] */
    private array $files = [];
    private string $fixtureDirectory;
    private string $originalPath;
    private string $ffprobePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPath = (string) getenv(name: 'PATH');
        $this->fixtureDirectory = sys_get_temp_dir() . '/vocal-upload-' . bin2hex(string: random_bytes(length: 8));
        self::assertTrue(mkdir(directory: $this->fixtureDirectory));

        $this->ffprobePath = $this->fixtureDirectory . '/ffprobe';
        self::assertNotFalse(file_put_contents(filename: $this->ffprobePath, data: "#!/bin/sh\nprintf 'audio\\n10\\n'\n"));
        self::assertTrue(chmod(filename: $this->ffprobePath, permissions: 0755));
        $this->files[] = $this->ffprobePath;
        putenv(assignment: 'PATH=' . $this->fixtureDirectory . \PATH_SEPARATOR . $this->originalPath);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (file_exists(filename: $file)) {
                unlink(filename: $file);
            }
        }
        rmdir(directory: $this->fixtureDirectory);
        putenv(assignment: 'PATH=' . $this->originalPath);
        parent::tearDown();
    }

    public function testPersistsAnAuthenticatedVocalContribution(): void
    {
        $path = $this->createFile(size: 1024, contents: 'audio');
        $file = $this->createMock(UploadedFile::class);
        $file->method('getError')->willReturn(\UPLOAD_ERR_OK);
        $file->method('getSize')->willReturn(1024);
        $file->method('isValid')->willReturn(true);
        $file->method('getMimeType')->willReturn('audio/webm');
        $file->method('getPathname')->willReturn($path);
        $file->method('guessExtension')->willReturn('webm');

        $media = (new Media())->setContentType(contentType: 'audio/webm');
        $mediaManager = $this->createMock(MediaManager::class);
        $mediaManager->expects(self::once())
            ->method('validateUploadedFile')
            ->with($file, ['audio/webm', 'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'video/webm', 'video/mp4'], self::isInstanceOf(MaxVocalFolderSize::class))
        ;
        $mediaManager->expects(self::once())
            ->method('createFileFromUploadedFile')
            ->with(
                self::isInstanceOf(UploadedFile::class),
                Media::VOCAL_CONTRIBUTION_CONTEXT,
                null,
                'Anonyme',
                false
            )
            ->willReturn($media)
        ;

        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('commit');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(VocalContribution::class));
        $entityManager->expects(self::once())->method('flush');

        $toggleManager = $this->createStub(ToggleManager::class);
        $toggleManager->method('isActive')->willReturn(true);
        $collectStepRepository = $this->createStub(CollectStepRepository::class);
        $collectStepRepository->method('findVocalContributionStep')->willReturn(new CollectStep());
        $user = new User();
        $service = new VocalContributionUploadService(
            mediaManager: $mediaManager,
            mediaProvider: $this->createStub(MediaProvider::class),
            entityManager: $entityManager,
            participantHelper: $this->createStub(ParticipantHelper::class),
            toggleManager: $toggleManager,
            durationResolver: new VocalContributionDurationResolver(),
            collectStepRepository: $collectStepRepository,
            mediaSizeLimit: '10M'
        );

        $contribution = $service->upload(file: $file, user: $user, participantToken: null);

        self::assertSame($media, $contribution->getMedia());
        self::assertSame($user, $contribution->getUser());
        self::assertSame(10, $media->getLength());
    }

    public function testRejectsFilesLargerThanConfiguredLimitWith413(): void
    {
        $path = $this->createFile(size: 10 * 1024 * 1024 + 1);

        $this->assertUploadRejected(
            file: new UploadedFile(path: $path, originalName: 'voice.webm', mimeType: null, error: \UPLOAD_ERR_OK, test: true),
            expectedStatus: 413
        );
    }

    public function testAcceptsUploadWhenDurationProbeTimesOut(): void
    {
        self::assertNotFalse(file_put_contents(filename: $this->ffprobePath, data: "#!/bin/sh\nsleep 4\n"));
        $path = $this->createFile(size: 1024, contents: 'audio');
        $file = $this->createMock(UploadedFile::class);
        $file->method('getError')->willReturn(\UPLOAD_ERR_OK);
        $file->method('getSize')->willReturn(1024);
        $file->method('isValid')->willReturn(true);
        $file->method('getMimeType')->willReturn('audio/webm');
        $file->method('getPathname')->willReturn($path);
        $file->method('guessExtension')->willReturn('webm');

        $media = (new Media())->setContentType(contentType: 'audio/webm');
        $mediaManager = $this->createMock(MediaManager::class);
        $mediaManager->expects(self::once())->method('validateUploadedFile');
        $mediaManager->expects(self::once())
            ->method('createFileFromUploadedFile')
            ->willReturn($media)
        ;
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('commit');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(VocalContribution::class));
        $entityManager->expects(self::once())->method('flush');
        $toggleManager = $this->createStub(ToggleManager::class);
        $toggleManager->method('isActive')->willReturn(true);
        $collectStepRepository = $this->createStub(CollectStepRepository::class);
        $collectStepRepository->method('findVocalContributionStep')->willReturn(new CollectStep());
        $service = new VocalContributionUploadService(
            mediaManager: $mediaManager,
            mediaProvider: $this->createStub(MediaProvider::class),
            entityManager: $entityManager,
            participantHelper: $this->createStub(ParticipantHelper::class),
            toggleManager: $toggleManager,
            durationResolver: new VocalContributionDurationResolver(),
            collectStepRepository: $collectStepRepository,
            mediaSizeLimit: '10M'
        );

        $contribution = $service->upload(file: $file, user: new User(), participantToken: null);

        self::assertSame($media, $contribution->getMedia());
        self::assertNull($media->getLength());
    }

    public function testRejectsUnsupportedMimeTypesWith415(): void
    {
        $path = $this->createFile(size: 1024, contents: 'not an audio file');

        $this->assertUploadRejected(
            file: new UploadedFile(path: $path, originalName: 'voice.webm', mimeType: null, error: \UPLOAD_ERR_OK, test: true),
            expectedStatus: 415
        );
    }

    private function assertUploadRejected(UploadedFile $file, int $expectedStatus): void
    {
        try {
            $this->service()->upload(file: $file, user: null, participantToken: null);
            self::fail('The upload should have been rejected.');
        } catch (VocalContributionUploadException $exception) {
            self::assertSame('INVALID_VOICE_MESSAGE', $exception->errorCode);
            self::assertSame($expectedStatus, $exception->statusCode);
        }
    }

    private function service(): VocalContributionUploadService
    {
        $toggleManager = $this->createStub(ToggleManager::class);
        $toggleManager->method('isActive')->willReturn(true);

        return new VocalContributionUploadService(
            mediaManager: $this->createMock(MediaManager::class),
            mediaProvider: $this->createStub(MediaProvider::class),
            entityManager: $this->createStub(EntityManagerInterface::class),
            participantHelper: $this->createStub(ParticipantHelper::class),
            toggleManager: $toggleManager,
            durationResolver: new VocalContributionDurationResolver(),
            collectStepRepository: $this->createStub(CollectStepRepository::class),
            mediaSizeLimit: '10M'
        );
    }

    private function createFile(int $size, string $contents = ''): string
    {
        $path = tempnam(directory: sys_get_temp_dir(), prefix: 'vocal-upload-');
        self::assertNotFalse($path);
        $this->files[] = $path;

        if ('' !== $contents) {
            file_put_contents(filename: $path, data: $contents);
        } else {
            if ($size < 0) {
                throw new \InvalidArgumentException(message: 'The file size must be positive.');
            }

            $handle = fopen(filename: $path, mode: 'w');
            self::assertIsResource($handle);
            ftruncate(stream: $handle, size: $size);
            fclose(stream: $handle);
        }

        return $path;
    }
}
