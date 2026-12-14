<?php

namespace CapcoTests\Command;

use Capco\AppBundle\Command\ExportVocalContributionsCommand;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\VocalContributionFilenameResolver;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 *
 * @covers \Capco\AppBundle\Command\ExportVocalContributionsCommand
 */
class ExportVocalContributionsCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/vocal-export-' . bin2hex(string: random_bytes(length: 8));
        (new Filesystem())->mkdir(dirs: $this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove(files: $this->directory);
    }

    public function testExportsFilesWithContributionIds(): void
    {
        $withEmail = (new VocalContribution())
            ->setId(id: 'contribution-with-email')
            ->setParticipant(participant: (new Participant())->setEmail(email: 'author@example.com'))
        ;
        $withoutEmail = (new VocalContribution())
            ->setId(id: 'anonymous-contribution')
        ;
        $firstPath = $this->directory . '/first.webm';
        $secondPath = $this->directory . '/second.ogg';
        file_put_contents(filename: $firstPath, data: 'first vocal');
        file_put_contents(filename: $secondPath, data: 'second vocal');

        $firstMedia = (new Media())
            ->setId(id: 'first-media')
            ->setContentType(contentType: 'audio/webm')
        ;
        $secondMedia = (new Media())
            ->setId(id: 'second-media')
            ->setContentType(contentType: 'audio/ogg')
        ;
        $withEmail->setMedia(media: $firstMedia);
        $withoutEmail->setMedia(media: $secondMedia);

        $query = $this->createMock(AbstractQuery::class);
        $query->expects(self::once())
            ->method('toIterable')
            ->willReturn((static function () use ($withEmail, $withoutEmail): iterable {
                yield $withEmail;

                yield $withoutEmail;
            })())
        ;
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(self::once())
            ->method('getQuery')
            ->willReturn($query)
        ;
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->expects(self::once())
            ->method('createQueryBuilder')
            ->with('v')
            ->willReturn($queryBuilder)
        ;
        $mediaProvider = $this->createMock(MediaProvider::class);
        $mediaProvider->expects(self::exactly(2))
            ->method('getPrivateVoiceMessagePath')
            ->willReturnCallback(static fn (Media $media): string => match ($media->getId()) {
                'first-media' => $firstPath,
                'second-media' => $secondPath,
                default => throw new \LogicException(message: 'Unexpected media.'),
            })
        ;

        $archivePath = $this->directory . '/vocals_2026-10-13.zip';
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('clear');
        $commandTester = new CommandTester(command: new ExportVocalContributionsCommand(
            repository: $repository,
            mediaProvider: $mediaProvider,
            filenameResolver: new VocalContributionFilenameResolver(),
            entityManager: $entityManager
        ));

        self::assertSame(0, $commandTester->execute(input: ['--filePath' => $archivePath]));
        self::assertFileExists($archivePath);

        $archive = new \ZipArchive();
        self::assertTrue($archive->open(filename: $archivePath));
        self::assertSame([
            'contribution-with-email.webm',
            'anonymous-contribution.ogg',
        ], [
            $archive->getNameIndex(index: 0),
            $archive->getNameIndex(index: 1),
        ]);
        self::assertSame('first vocal', $archive->getFromName(name: 'contribution-with-email.webm'));
        self::assertSame('second vocal', $archive->getFromName(name: 'anonymous-contribution.ogg'));
        self::assertTrue($archive->close());
    }

    public function testRequiresAnArchivePath(): void
    {
        $repository = $this->createMock(VocalContributionRepository::class);
        $mediaProvider = $this->createMock(MediaProvider::class);
        $commandTester = new CommandTester(command: new ExportVocalContributionsCommand(
            repository: $repository,
            mediaProvider: $mediaProvider,
            filenameResolver: new VocalContributionFilenameResolver(),
            entityManager: $this->createStub(EntityManagerInterface::class)
        ));

        self::assertSame(2, $commandTester->execute(input: []));
        self::assertStringContainsString('archive path is required', $commandTester->getDisplay());
    }

    public function testRemovesPartialArchiveWhenAVocalFileIsMissing(): void
    {
        $vocal = (new VocalContribution())
            ->setId(id: 'missing-vocal')
            ->setMedia(media: (new Media())->setId(id: 'missing-media'))
        ;
        $query = $this->createMock(AbstractQuery::class);
        $query->method('toIterable')->willReturn([$vocal]);
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);
        $mediaProvider = $this->createMock(MediaProvider::class);
        $mediaProvider->method('getPrivateVoiceMessagePath')->willReturn($this->directory . '/missing.webm');

        $archivePath = $this->directory . '/incomplete.zip';
        $commandTester = new CommandTester(command: new ExportVocalContributionsCommand(
            repository: $repository,
            mediaProvider: $mediaProvider,
            filenameResolver: new VocalContributionFilenameResolver(),
            entityManager: $this->createStub(EntityManagerInterface::class)
        ));

        $this->expectException(\RuntimeException::class);

        try {
            $commandTester->execute(input: ['--filePath' => $archivePath]);
        } finally {
            self::assertFileDoesNotExist($archivePath);
        }
    }
}
