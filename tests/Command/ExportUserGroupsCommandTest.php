<?php

namespace Capco\Tests\Command;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Uses shared export paths without failure-safe final cleanup; fixture changes, where used,
 * are restored only after successful assertions.
 */
class ExportUserGroupsCommandTest extends KernelTestCase
{
    use CommandTestTrait;

    final public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/user-groups';
    final public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/user-groups';
    final public const EXPECTED_FILE_NAMES = [
        'user_groups',
    ];
    final public const FULL_SUFFIX = '.csv';
    final public const COMMAND = 'capco:export:user-groups';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $completedFileNames = self::getCompletedFileNames(suffix: self::FULL_SUFFIX);

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: $completedFileNames);
    }
}
