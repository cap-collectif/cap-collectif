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
class ExportDebateParticipantsCommandTest extends DatabaseCommandTestCase
{
    use CommandTestTrait;
    use ExportOutputIsolationTrait;
    public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/debate';
    public const EXPECTED_FILE_NAMES = [
        'participants_debat-du-mois_pour-ou-contre-le-reconfinement',
        'participants_debat-sur-le-cannabis_pour-ou-contre-la-legalisation-du-cannabis',
        'participants_debat-wysiwyg_le-lait-avant-les-cereales',
        'participants_debats-sur-la-vie_pourquoi-la-mort',
        'participants_debats-sur-la-vie_pourquoi-la-vie',
        'participants_projet-avec-administrateur-de-projet_debat-admin-projet',
    ];
    public const FULL_SUFFIX = '.csv';
    public const SIMPLIFIED_SUFFIX = '_simplified.csv';
    public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/debate';
    public const COMMAND = 'capco:export:debate:participants';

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

        $fullFileNames = $this->getCompletedFileNames(suffix: self::FULL_SUFFIX);
        $simplifiedFileNames = $this->getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX);

        $expectedFiles = array_merge($simplifiedFileNames, $fullFileNames);
        foreach ($expectedFiles as $expectedFile) {
            self::assertArrayHasKey($expectedFile, $actualOutputs);
            self::assertFileExists(self::EXPECTED_DIRECTORY . '/' . $expectedFile);
        }
        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: $expectedFiles);
    }

    public function testIfFileIsGeneratedIfUserWasUpdated(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        // This fixture is the author participating in the project-admin debate.
        $this->entityManager->getConnection()->executeStatement(
            sql: 'UPDATE fos_user SET updated_at = :updatedAt WHERE id = :id',
            params: ['updatedAt' => '2099-01-01 00:00:00', 'id' => 'user42']
        );

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('participants_projet-avec-administrateur-de-projet_debat-admin-projet_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('participants_projet-avec-administrateur-de-projet_debat-admin-projet.csv', $commandTester->getDisplay());
        $this->assertSame(0, $code);
    }
}
