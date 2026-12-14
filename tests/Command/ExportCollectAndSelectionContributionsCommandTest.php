<?php

namespace Capco\Tests\Command;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\InputOption;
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
class ExportCollectAndSelectionContributionsCommandTest extends KernelTestCase
{
    use CommandTestTrait;
    public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports';
    public const EXPECTED_FILE_NAMES = [
        'collect' => [
            'contributions_un-avenir-meilleur-pour-les-nains-de-jardins-custom-access_collecte-des-propositions-liberer-les-nains-de-jardin',
            'contributions_solidarite-covid-19_collecte-de-projets',
            'contributions_sauvons-nos-cafes_soutenons-nos-bistros-et-cafes-dans-cette-periode-difficile',
            'contributions_qui-doit-conquerir-le-monde-visible-par-les-admins-seulement_collecte-des-propositions-pour-conquerir-le-monde',
            'contributions_questions-responses_collecte-des-questions-chez-youpie',
            'contributions_projet-pour-consolider-les-exports_etape-de-depot-des-exports',
            'contributions_projet-condition-requise-sms_budget-participatif-du-projet-avec-condition-requise-sms',
            'contributions_projet-avec-beaucoup-dopinions_collecte-des-propositions-avec-questions-qui-va-etre-jetee',
            'contributions_projet-avec-administrateur-de-projet_budget-participatif-du-projet-avec-administrateur-de-projet',
            'contributions_project-pour-la-force-visible-par-mauriau-seulement_collecte-des-propositions-pour-la-force',
            'contributions_project-pour-la-creation-de-la-capcobeer-visible-par-admin-seulement_collecte-des-propositions-pour-la-capcobeer',
            'contributions_project-analyse_collecte-des-propositions-pour-analyse',
            'contributions_depot-avec-selection-vote-simple_depot-ferme',
            'contributions_depot-avec-selection-vote-budget_collecte-des-propositions-1',
            'contributions_budget-participatif-rennes_collecte-des-propositions',
            'contributions_budget-participatif-rennes_collecte-des-propositions-privee',
            'contributions_budget-participatif-rennes_collecte-des-propositions-fermee',
            'contributions_budget-participatif-rennes_collecte-des-propositions-avec-questions',
            'contributions_budget-participatif-idf_collecte-des-projets-idf-privee',
            'contributions_budget-participatif-idf-3_etape-fermee-mais-on-peut-modifier-les-reseaux-sociaux-des-propositions',
            'contributions_budget-participatif-idf-3_collecte-vote-par-sms',
            'contributions_budget-participatif-idf-3_collecte-des-projets-idf-brp-3',
            'contributions_budget-participatif-dorganisation_collecte-des-propositions-privee',
            'contributions_budget-avec-vote-limite_collecte-avec-vote-simple-limite-1',
            'contributions_bp-avec-vote-classement_collecte-avec-vote-classement-limite',
            'contributions_bp-avec-archivage-des-propositions_collecte-des-propositions-avec-archivage',
            'contributions_appel-a-projets_collecte-des-propositions-avec-vote-simple',
            'contributions_budget-participatif-rennes_depot-avec-vote',
        ],
        'selection' => [
            'contributions_questions-responses_selection-de-questions-avec-vote-classement-limite',
            'contributions_projet-pour-consolider-les-exports_selectionstepexport',
            'contributions_depot-avec-selection-vote-simple_selection-avec-vote-simple',
            'contributions_depot-avec-selection-vote-budget_selection-avec-vote-selon-le-budget',
            'contributions_budget-participatif-rennes_selection',
            'contributions_budget-participatif-rennes_selection-a-venir',
            'contributions_budget-participatif-rennes_fermee',
            'contributions_budget-participatif-idf_etudes-des-projets',
            'contributions_budget-participatif-idf-3_vote-des-franciliens',
            'contributions_budget-participatif-idf-3_le-suivi-des-projets-laureats',
            'contributions_budget-avec-vote-limite_selection-avec-vote-budget-limite',
            'contributions_bp-avec-vote-classement_selection-avec-vote-classement-limite',
            'contributions_budget-participatif-rennes_vainqueur',
        ],
    ];
    public const FULL_SUFFIX = '.csv';
    public const SIMPLIFIED_SUFFIX = '_simplified.csv';
    public const GROUPED_SUFFIX = '_grouped.csv';
    public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export';
    public const OUTPUT_DIRECTORIES_STEP_TYPE = [
        'collect' => self::OUTPUT_DIRECTORY . '/collect',
        'selection' => self::OUTPUT_DIRECTORY . '/selection',
    ];
    public const CAPCO_EXPORT_COLLECT_SELECTION_CONTRIBUTIONS = 'capco:export:collect-selection:contributions';
    private const COLLECT_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS = 'contributions_budget-participatif-rennes_collecte-des-propositions_grouped.csv';
    private const SELECTION_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS = 'contributions_budget-participatif-rennes_fermee_grouped.csv';
    private const OUTPUTS_WITH_PHP_VERSION_DEPENDENT_PROPOSAL_LOCATION_ROWS = [
        'contributions_budget-participatif-idf-3_collecte-des-projets-idf-brp-3',
        'contributions_budget-participatif-idf-3_vote-des-franciliens',
    ];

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
            name: self::CAPCO_EXPORT_COLLECT_SELECTION_CONTRIBUTIONS,
            outputDirs: array_values(array: self::OUTPUT_DIRECTORIES_STEP_TYPE),
            customOptions: [
                '--selectionSteps' => InputOption::VALUE_NONE,
                '--collectSteps' => InputOption::VALUE_NONE,
            ]
        );

        $completedFileNames = $this->getCompletedFileNames(suffix: self::FULL_SUFFIX, expectedFileNames: array_merge(...array_values(array: self::EXPECTED_FILE_NAMES)));
        $simplifiedFileNames = $this->getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX, expectedFileNames: array_merge(...array_values(array: self::EXPECTED_FILE_NAMES)));
        $groupedFileNames = $this->getCompletedFileNames(suffix: self::GROUPED_SUFFIX, expectedFileNames: array_merge(...array_values(array: self::EXPECTED_FILE_NAMES)));

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: [
            self::EXPECTED_DIRECTORY . '/collect' => [...$completedFileNames, ...$groupedFileNames],
            self::EXPECTED_DIRECTORY . '/selection' => [...$simplifiedFileNames, ...$groupedFileNames],
        ]);

        $this->assertArrayHasKey(self::COLLECT_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS, $actualOutputs);
        $collectGroupedOutput = $actualOutputs[self::COLLECT_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS];
        $this->assertIsString($collectGroupedOutput);
        $this->assertStringNotContainsString('proposalDraftWithNotConfirmedAuthor', $collectGroupedOutput);
        $this->assertStringNotContainsString('proposalTrashedVisible1', $collectGroupedOutput);
        $this->assertStringNotContainsString('proposalTrashedInvisible1', $collectGroupedOutput);

        $this->assertArrayHasKey(self::SELECTION_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS, $actualOutputs);
        $selectionGroupedOutput = $actualOutputs[self::SELECTION_GROUPED_OUTPUT_WITH_EXCLUDED_PROPOSALS];
        $this->assertIsString($selectionGroupedOutput);
        $this->assertStringNotContainsString('proposal106', $selectionGroupedOutput);
        $this->assertStringNotContainsString('115-1106', $selectionGroupedOutput);
        $this->assertStringNotContainsString('1075', $selectionGroupedOutput);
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
                    $this->assertIsString($expectedOutput);
                    $this->assertIsString($actualOutput);

                    $this->assertSame(
                        $this->normalizePhpVersionDependentFixtureRows(fileName: $expectedFileName, output: $expectedOutput),
                        $this->normalizePhpVersionDependentFixtureRows(fileName: $expectedFileName, output: $actualOutput),
                        $expectedFileName
                    );
                }
            }
        }
    }

    private function normalizePhpVersionDependentFixtureRows(string $fileName, string $output): string
    {
        foreach (self::OUTPUTS_WITH_PHP_VERSION_DEPENDENT_PROPOSAL_LOCATION_ROWS as $outputPrefix) {
            if (!str_starts_with(haystack: $fileName, needle: $outputPrefix)) {
                continue;
            }

            $dynamicFixtureRowsCount = 0;
            $stableRows = [];

            foreach (explode(separator: "\n", string: $output) as $row) {
                if (str_contains(haystack: $row, needle: 'proposalLocation')) {
                    ++$dynamicFixtureRowsCount;

                    continue;
                }

                $stableRows[] = $row;
            }

            // These volume fixtures use Faker-generated values that differ between PHP versions.
            return implode(separator: "\n", array: $stableRows) . "\n__phpVersionDependentFixtureRows:" . $dynamicFixtureRowsCount;
        }

        return $output;
    }
}
