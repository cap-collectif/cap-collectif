<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Finder\Finder;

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
class ExportCollectAndSelectionVotesCommandTest extends KernelTestCase
{
    use CommandTestTrait;

    public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports';
    public const EXPECTED_FILE_NAMES = [
        'collect' => [
            'votes_appel-a-projets_collecte-des-propositions-avec-vote-simple_simplified',
            'votes_budget-participatif-idf-3_collecte-vote-par-sms_simplified',
            'votes_bp-avec-vote-classement_collecte-avec-vote-classement-limite_simplified',
            'votes_projet-pour-consolider-les-exports_etape-de-depot-des-exports_simplified',
            'votes_bp-vote-etape-de-depot_collecte-des-propositions-vote-parcours-min-3-max-5_simplified',
            'votes_questions-responses_collecte-des-questions-chez-youpie_simplified',
        ],
        'selection' => [
            'votes_bp-avec-vote-classement_selection-avec-vote-classement-limite_simplified',
            'votes_budget-participatif-rennes_fermee_simplified',
            'votes_bp-vote-parcours_vote-parcours-min-3-max-5_simplified',
            'votes_budget-participatif-rennes_selection_simplified',
            'votes_budget-avec-vote-limite_selection-avec-vote-budget-limite_simplified',
            'votes_depot-avec-selection-vote-budget_selection-avec-vote-selon-le-budget_simplified',
            'votes_budget-participatif-idf-3_le-suivi-des-projets-laureats_simplified',
            'votes_projet-pour-consolider-les-exports_selectionstepexport_simplified',
            'votes_budget-participatif-idf-3_vote-des-franciliens_simplified',
            'votes_questions-responses_selection-de-questions-avec-vote-classement-limite_simplified',
        ],
    ];
    public const SIMPLIFIED_SUFFIX = '_simplified';
    public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export';
    public const OUTPUT_DIRECTORIES_STEP_TYPE = [
        'collect' => self::OUTPUT_DIRECTORY . '/collect',
        'selection' => self::OUTPUT_DIRECTORY . '/selection',
    ];
    public const CAPCO_EXPORT_COLLECT_SELECTION_VOTES = 'capco:export:collect-selection:votes';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testCommand(): void
    {
        foreach (self::OUTPUT_DIRECTORIES_STEP_TYPE as $outputDir) {
            $this->emptyOutputDirectory(outputDir: $outputDir);
        }

        $actualOutputs = $this->executeCommand(
            name: self::CAPCO_EXPORT_COLLECT_SELECTION_VOTES,
            outputDirs: array_values(array: self::OUTPUT_DIRECTORIES_STEP_TYPE)
        );

        $simplifiedFileNames = $this->getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX, expectedFileNames: array_merge(...array_values(array: self::EXPECTED_FILE_NAMES)));

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: [
            self::EXPECTED_DIRECTORY . '/collect' => $simplifiedFileNames,
            self::EXPECTED_DIRECTORY . '/selection' => $simplifiedFileNames,
        ]);
    }

    public function testCommandWithStepIdOption(): void
    {
        foreach (self::OUTPUT_DIRECTORIES_STEP_TYPE as $outputDir) {
            $this->emptyOutputDirectory(outputDir: $outputDir);
        }

        $doctrine = self::getContainer()->get(id: 'doctrine');

        /** @var array<int, CollectStep> $collectSteps */
        $collectSteps = $doctrine->getRepository(CollectStep::class)->findWithVotes();

        /** @var array<int, SelectionStep> $selectionSteps */
        $selectionSteps = $doctrine->getRepository(SelectionStep::class)->findWithVotes();

        $step = $collectSteps[0] ?? $selectionSteps[0] ?? null;

        $this->assertNotNull($step);

        $actualOutputs = $this->executeCommand(
            name: self::CAPCO_EXPORT_COLLECT_SELECTION_VOTES,
            outputDirs: array_values(array: self::OUTPUT_DIRECTORIES_STEP_TYPE),
            customOptions: [
                '--stepId' => $step->getId(),
            ]
        );

        $this->assertCount(1, $actualOutputs);
    }

    /**
     * @param array<string, bool|string> $actualOutputs
     * @param array<string, string[]>    $expectedFiles
     */
    private function assertOutputs(array $actualOutputs, array $expectedFiles): void
    {
        foreach ($expectedFiles as $expectedDir => $files) {
            $finder = new Finder();
            $finder->files()->in(dirs: $expectedDir)->name(patterns: $files);

            foreach ($finder as $file) {
                $expectedFileName = $file->getRelativePathname();

                $isDirectory = $file->isDir();

                if (!$isDirectory) {
                    $this->assertArrayHasKey($expectedFileName, $actualOutputs);

                    $expectedOutput = file_get_contents(filename: $expectedDir . '/' . $expectedFileName);
                    $actualOutput = $actualOutputs[$expectedFileName];

                    $this->assertSame($expectedOutput, $actualOutput);
                }
            }
        }
    }
}
