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
class ExportDebateGroupedCommandTest extends KernelTestCase
{
    use CommandTestTrait;
    public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/debate';
    public const EXPECTED_FILE_NAMES = [
        'contributions_debat-sur-le-cannabis_pour-ou-contre-la-legalisation-du-cannabis_grouped',
        'contributions_debat-du-mois_pour-ou-contre-le-reconfinement_grouped',
        'contributions_projet-avec-administrateur-de-projet_debat-admin-projet_grouped',
        'contributions_debat-wysiwyg_le-lait-avant-les-cereales_groupe',
    ];
    public const FULL_SUFFIX = '.csv';
    public const GROUPED_SUFFIX = '_grouped.csv';
    public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/debate';
    public const COMMAND = 'capco:export:debate-grouped';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $groupedFileNames = self::getCompletedFileNames(suffix: self::GROUPED_SUFFIX);

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: array_merge($groupedFileNames));
    }
}
