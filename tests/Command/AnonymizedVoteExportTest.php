<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

/**
 * @internal
 *
 * @coversNothing
 */
final class AnonymizedVoteExportTest extends DatabaseCommandTestCase
{
    public function testSelectionVoteAuthorIsTranslatedInFullAndGroupedExports(): void
    {
        $this->entityManager->getConnection()->update(table: 'fos_user', data: [
            'username' => 'global.user.anonymized',
            'deleted_account_at' => '2020-01-01',
        ], criteria: ['id' => 'user5']);

        $this->assertExportedNames(stepId: 'selectionStepExport', filename: 'selection/contributions_projet-pour-consolider-les-exports_selectionstepexport', expectedNames: [1058 => 'Profil anonymisé']);
    }

    public function testCollectVoteExportDistinguishesAnonymizedParticipantsFromActiveUsers(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'participant', data: [
            'username' => 'global.user.anonymized',
            'anonymized_at' => '2020-01-01',
        ], criteria: ['id' => 'participant3']);
        $connection->update(table: 'fos_user', data: ['username' => 'global.user.anonymized'], criteria: ['id' => 'user1']);

        $this->assertExportedNames(stepId: 'collectstepSmsVoteIdf3', filename: 'collect/contributions_budget-participatif-idf-3_collecte-vote-par-sms', expectedNames: [
            2067 => 'global.user.anonymized',
            2069 => 'Profil anonymisé',
        ]);
    }

    /** @param array<int, string> $expectedNames */
    private function assertExportedNames(string $stepId, string $filename, array $expectedNames): void
    {
        $directory = $this->temporaryFilePath(filename: '');
        self::getContainer()->set(id: ContributionsFilePathResolver::class, service: new ContributionsFilePathResolver(exportDirectory: $directory));
        $translator = new Translator(locale: 'fr-FR');
        $translator->addLoader(format: 'array', loader: new ArrayLoader());
        $translator->addResource(format: 'array', resource: ['global.user.anonymized' => 'Profil anonymisé'], locale: 'fr-FR', domain: 'CapcoAppBundle');
        self::getContainer()->set(id: ContributorNameResolver::class, service: new ContributorNameResolver(translator: $translator));

        $tester = $this->createCommandTester(commandName: 'capco:export:collect-selection:contributions');
        $tester->execute(input: ['--stepId' => $stepId, '--force' => true]);
        $tester->assertCommandIsSuccessful();

        foreach (['.csv' => 'export_proposal_votes_author_username', '_grouped.csv' => 'export_participant_username'] as $suffix => $nameColumn) {
            $csv = file_get_contents(filename: $directory . $filename . $suffix);
            self::assertIsString($csv);
            $rows = (new CsvEncoder())->decode(data: $csv, format: 'csv', context: [CsvEncoder::DELIMITER_KEY => ';']);
            $namesByVote = array_column(array: $rows, column_key: $nameColumn, index_key: 'export_proposal_votes_id');
            foreach ($expectedNames as $voteId => $name) {
                self::assertSame($name, $namesByVote[$voteId]);
            }
        }
    }
}
