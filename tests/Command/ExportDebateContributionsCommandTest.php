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
class ExportDebateContributionsCommandTest extends KernelTestCase
{
    use CommandTestTrait;
    final public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports';
    final public const EXPECTED_FILE_NAMES = [
        'contributions_debat-du-mois_pour-ou-contre-le-reconfinement',
        'contributions_debat-sur-le-cannabis_pour-ou-contre-la-legalisation-du-cannabis',
        'contributions_debat-wysiwyg_le-lait-avant-les-cereales',
        'contributions_projet-avec-administrateur-de-projet_debat-admin-projet',
    ];
    final public const FULL_SUFFIX = '.csv';
    final public const SIMPLIFIED_SUFFIX = '_simplified.csv';
    final public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export';
    final public const COMMAND = 'capco:export:debate:contributions';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $fullFileNames = $this->getCompletedFileNames(suffix: self::FULL_SUFFIX);
        $simplifiedFileNames = $this->getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX);

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: array_merge($simplifiedFileNames, $fullFileNames));
    }
}
