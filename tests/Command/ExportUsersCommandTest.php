<?php

namespace Capco\Tests\Command;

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
        $this->isolateExportDirectory(self::OUTPUT_DIRECTORY);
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

        $actualOutputs = $this->executeCommand(self::COMMAND);

        $completedFileNames = self::getCompletedFileNames(self::FULL_SUFFIX);

        self::assertSame($completedFileNames, array_keys($actualOutputs));
        $this->assertOutputs($actualOutputs, $completedFileNames);
    }
}
