<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\UserArchive;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Checks deletedAt on the preloaded archive instead of reloading it to prove the deletion
 * state was persisted.
 */
class DeleteUserArchiveCommandTest extends DatabaseCommandTestCase
{
    private ?string $archivePath = null;

    protected function tearDown(): void
    {
        if (null !== $this->archivePath) {
            (new Filesystem())->remove(files: $this->archivePath);
        }

        parent::tearDown();
    }

    public function testDeletesReadyArchiveRequestedMoreThanSevenDaysAgo(): void
    {
        $archiveRepository = $this->entityManager->getRepository(UserArchive::class);
        foreach ($archiveRepository->findAll() as $existingArchive) {
            if (null === $existingArchive->getDeletedAt()) {
                $existingArchive->setDeletedAt(new \DateTime());
            }
        }

        $user = $this->entityManager->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $user);

        $archiveFilename = 'delete-user-archive-test-' . bin2hex(string: random_bytes(length: 8)) . '.zip';
        $archive = (new UserArchive())
            ->setUser(user: $user)
            ->setRequestedAt(requestedAt: (new \DateTime())->modify(modifier: '-8 days'))
            ->setReady(ready: true)
            ->setPath(path: $archiveFilename)
        ;
        $this->entityManager->persist($archive);
        $this->entityManager->flush();

        $this->archivePath = __DIR__ . '/../../public/export/' . $archiveFilename;
        file_put_contents(filename: $this->archivePath, data: 'archive');
        self::assertFileExists($this->archivePath);

        $commandTester = $this->createCommandTester(commandName: 'capco:user_archives:delete');
        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString('1 archives to delete.', $commandTester->getDisplay());
        self::assertFileDoesNotExist($this->archivePath);
        self::assertNotNull($archive->getDeletedAt());
    }
}
