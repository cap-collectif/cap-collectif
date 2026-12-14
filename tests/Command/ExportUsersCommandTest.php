<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Command\Serializer\UserNormalizer;
use Capco\AppBundle\Command\Service\FilePathResolver\UsersFilePathResolver;
use Capco\AppBundle\Command\Service\UserExporter;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Provider\LocaleProvider;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises CLI output against the fixture export contract with SQL rollback and failure-safe file restoration.
 */
class ExportUsersCommandTest extends DatabaseCommandTestCase
{
    use CommandTestTrait;
    use ExportOutputIsolationTrait;

    final public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/users';
    final public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/users';
    final public const EXPECTED_FILE_NAMES = [
        'users',
    ];
    final public const FULL_SUFFIX = '.csv';
    final public const COMMAND = 'capco:export:users';

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('test', self::$kernel->getEnvironment());
        $this->isolateExportDirectory(directory: self::OUTPUT_DIRECTORY);
    }

    protected function tearDown(): void
    {
        try {
            $this->restoreExportDirectory();
        } finally {
            parent::tearDown();
        }
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $completedFileNames = self::getCompletedFileNames(suffix: self::FULL_SUFFIX);

        self::assertSame($completedFileNames, array_keys(array: $actualOutputs));
        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: $completedFileNames);
    }

    /**
     * @dataProvider provideBatchBoundaries
     */
    public function testExportsEachUserOnceAcrossBatchBoundaries(int $tiedUsers, bool $includeOlderUser): void
    {
        $this->excludeFixtureUsers();
        $this->insertUsersWithSameCreationDate(count: $tiedUsers);
        $expectedIds = [];
        for ($number = $tiedUsers; $number >= 1; --$number) {
            $expectedIds[] = self::userId(number: $number);
        }

        if ($includeOlderUser) {
            $olderUserId = self::userId(number: $tiedUsers + 1);
            $this->insertUsers(ids: [$olderUserId], createdAt: '2020-01-01 10:00:00');
            $expectedIds[] = $olderUserId;
        }

        $exports = $this->executeCommand(name: self::COMMAND);
        self::assertSame(['users.csv'], array_keys(array: $exports));
        $content = $exports['users.csv'];
        self::assertIsString($content);
        self::assertStringStartsWith("\xEF\xBB\xBF", $content);
        self::assertSame(1, substr_count(haystack: $content, needle: "\xEF\xBB\xBF"));

        $csv = new \SplFileObject(filename: self::OUTPUT_DIRECTORY . '/users.csv');
        $header = $csv->fgetcsv(separator: ',', enclosure: '"', escape: '');
        self::assertSame("\xEF\xBB\xBFexport_participant_user_id", $header[0]);
        $actualIds = [];
        $columnCounts = [];
        while (false !== ($row = $csv->fgetcsv(separator: ',', enclosure: '"', escape: '')) && [null] !== $row) {
            $columnCounts[\count(value: $row)] = true;
            $actualIds[] = $row[0];
        }

        self::assertSame([\count(value: $header)], array_keys(array: $columnCounts));
        self::assertSame($expectedIds, $actualIds);
    }

    /** @return iterable<string, array{int, bool}> */
    public static function provideBatchBoundaries(): iterable
    {
        yield 'one full batch' => [UserExporter::BATCH_SIZE, false];

        yield 'creation-date tie across a full batch and a partial batch' => [UserExporter::BATCH_SIZE + 1, true];
    }

    public function testKeepsExistingExportWhenTheFirstBatchIsEmpty(): void
    {
        $this->excludeFixtureUsers();
        $previousExport = "user_id,username\nprevious-user,Previous user\n";
        $path = self::OUTPUT_DIRECTORY . '/users.csv';
        file_put_contents(filename: $path, data: $previousExport);

        $command = $this->createCommandTester(commandName: self::COMMAND);
        $command->execute(input: ['--force' => true, '--delimiter' => ',']);

        self::assertSame(0, $command->getStatusCode());
        self::assertStringContainsString('0 users has been exported', $command->getDisplay());
        self::assertSame($previousExport, file_get_contents(filename: $path));
        self::assertSame([], glob(pattern: self::OUTPUT_DIRECTORY . '/.users-export-*'));
    }

    public function testKeepsExistingExportWhenWritingTheSecondBatchFails(): void
    {
        $this->excludeFixtureUsers();
        $this->insertUsersWithSameCreationDate(count: UserExporter::BATCH_SIZE + 1);
        $previousExport = "user_id,username\nprevious-user,Previous user\n";
        $path = self::OUTPUT_DIRECTORY . '/users.csv';
        file_put_contents(filename: $path, data: $previousExport);

        $filesystem = new class extends Filesystem {
            public function appendToFile(string $filename, $content): void
            {
                throw new IOException(message: 'Unable to write the next batch.', code: 0, previous: null, path: $filename);
            }
        };
        $container = self::getContainer();
        $normalizer = $container->get(id: UserNormalizer::class);
        $repository = $container->get(id: UserRepository::class);
        $localeProvider = $container->get(id: LocaleProvider::class);
        \assert(assertion: $normalizer instanceof UserNormalizer);
        \assert(assertion: $repository instanceof UserRepository);
        \assert(assertion: $localeProvider instanceof LocaleProvider);

        $exporter = new UserExporter(
            fileSystem: $filesystem,
            usersFilePathResolver: new UsersFilePathResolver(exportDirectory: \dirname(path: self::OUTPUT_DIRECTORY) . '/'),
            userNormalizer: $normalizer,
            userRepository: $repository,
            localeProvider: $localeProvider,
            logger: new NullLogger(),
        );
        $exporter->initializeStyle(style: new SymfonyStyle(input: new ArrayInput(parameters: []), output: new NullOutput()));

        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Unable to write the next batch.');

        try {
            $exporter->exportUsers(delimiter: ',');
        } finally {
            self::assertSame(hash(algo: 'sha256', data: $previousExport), hash_file(algo: 'sha256', filename: $path), 'The published CSV must survive a failed batch.');
            self::assertSame([], glob(pattern: self::OUTPUT_DIRECTORY . '/.users-export-*'));
        }
    }

    private function excludeFixtureUsers(): void
    {
        $this->entityManager->getConnection()->executeStatement(
            sql: 'UPDATE fos_user SET roles = ?',
            params: [[UserRole::ROLE_SUPER_ADMIN]],
            types: [Types::ARRAY]
        );
    }

    private function insertUsersWithSameCreationDate(int $count): void
    {
        $transform = self::userId(...);

        $ids = [];

        foreach (range(start: 1, end: $count) as $key => $value) {
            $ids[$key] = $transform(number: $value);
        }
        foreach (array_chunk(array: $ids, length: 250) as $chunk) {
            $this->insertUsers(ids: $chunk, createdAt: '2020-01-02 10:00:00');
        }
    }

    /** @param list<string> $ids */
    private function insertUsers(array $ids, string $createdAt): void
    {
        $row = '(?, ?, 0, 0, 1, ?, ?, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0)';
        $values = implode(separator: ', ', array: array_fill(start_index: 0, count: \count(value: $ids), value: $row));
        $parameters = [];
        foreach ($ids as $id) {
            array_push($parameters, $id, $id, serialize(value: [UserRole::ROLE_USER]), $createdAt);
        }

        $this->entityManager->getConnection()->executeStatement(
            sql: 'INSERT INTO fos_user (
                id, slug, locked, credentials_expired, enabled, roles, created_at,
                proposal_votes_count, opinion_version_votes_count, source_votes_count, argument_votes_count,
                remind_account_confirmation, subscribed_to_proposal_news, vip, phone_confirmed,
                consent_external_communication, consent_internal_communication
            ) VALUES ' . $values,
            params: $parameters
        );
    }

    private static function userId(int $number): string
    {
        return sprintf('a0000000-0000-4000-8000-%012d', $number);
    }
}
