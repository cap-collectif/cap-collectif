<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks CLI fixture export contracts with SQL rollback, feature restoration and failure-safe output cleanup.
 */
class LegacyExportCommandsTest extends DatabaseCommandTestCase
{
    use ExportOutputIsolationTrait;

    private const EXPORT_DIRECTORY = __DIR__ . '/../../public/export';
    private const SNAPSHOT_DIRECTORY = __DIR__ . '/../../__snapshots__/exports';

    private ?TokenInterface $previousToken = null;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('test', self::$kernel->getEnvironment());
        $this->isolateExportDirectory(directory: self::EXPORT_DIRECTORY);

        // Legacy exports query administrative GraphQL fields, including disabled accounts.
        $admin = $this->entityManager->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        self::assertTrue($admin->isAdmin());
        $tokenStorage = self::getContainer()->get(id: 'security.token_storage');
        $this->previousToken = $tokenStorage->getToken();
        $tokenStorage->setToken(new UsernamePasswordToken(user: $admin, firewallName: 'main', roles: $admin->getRoles()));

        $snapshotUser = $this->entityManager->getRepository(User::class)->find(id: 'user5');
        \assert(assertion: $snapshotUser instanceof User);
        $snapshotUser->setConsentInternalCommunication(consentInternalCommunication: true);
        $this->entityManager->flush();
    }

    protected function tearDown(): void
    {
        try {
            $this->restoreExportDirectory();
        } finally {
            try {
                self::getContainer()->get(id: 'security.token_storage')->setToken($this->previousToken);
            } finally {
                parent::tearDown();
            }
        }
    }

    public static function featureFlagOverrides(): array
    {
        return [Manager::export => true, Manager::export_legacy_users => true, Manager::multilangue => false];
    }

    public function testAnalysisAndDecisionExportsContinueAfterProposalWithoutAccount(): void
    {
        $proposal = $this->entityManager->getRepository(Proposal::class)->find(id: 'proposalIdf1');
        $participant = $this->entityManager->getRepository(Participant::class)->find(id: 'participant1');
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertInstanceOf(Participant::class, $participant);
        $proposal->setContributor(contributor: $participant);
        $this->entityManager->flush();

        foreach (['analysis', 'decision'] as $export) {
            $tester = $this->executeCommand(
                commandName: 'capco:export:analysis',
                arguments: ['--delimiter' => ',', '--only-decisions' => 'decision' === $export]
            );
            self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());

            $csv = new \SplFileObject(filename: self::EXPORT_DIRECTORY . "/project-budget-participatif-idf-{$export}.csv");
            $headers = $csv->fgetcsv();
            self::assertIsArray($headers);
            $proposalColumn = array_search(needle: 'proposal_id', haystack: $headers, strict: true);
            $authorColumn = array_search(needle: 'proposal_author_id', haystack: $headers, strict: true);
            self::assertIsInt($proposalColumn);
            self::assertIsInt($authorColumn);

            $authors = [];
            while (false !== ($row = $csv->fgetcsv()) && [null] !== $row) {
                $authors[$row[$proposalColumn]] = $row[$authorColumn];
            }

            self::assertSame(base64_encode(string: 'Participant:participant1'), $authors[base64_encode(string: 'Proposal:proposalIdf1')]);
            self::assertArrayHasKey(base64_encode(string: 'Proposal:proposalIdf2'), $authors);
        }
    }

    /**
     * @dataProvider exportCommands
     *
     * @param array<string, bool|string> $arguments
     * @param list<string>               $expectedFiles
     */
    public function testExportMatchesBusinessSnapshots(
        string $commandName,
        array $arguments,
        array $expectedFiles
    ): void {
        $commandTester = $this->executeCommand(commandName: $commandName, arguments: $arguments);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        $this->assertExportedFilesMatchSnapshots(expectedFiles: $expectedFiles);
    }

    /**
     * @return iterable<string, array{string, array<string, bool|string>, list<string>}>
     */
    public static function exportCommands(): iterable
    {
        yield 'project contributors' => [
            'capco:export:projects-contributors',
            ['--delimiter' => ','],
            [
                'participants_appel-a-projets.csv',
                'participants_bp-avec-vote-classement.csv',
                'participants_budget-avec-vote-limite.csv',
                'participants_budget-participatif-rennes.csv',
                'participants_croissance-innovation-disruption.csv',
                'participants_depot-avec-selection-vote-budget.csv',
                'participants_depot-avec-selection-vote-simple.csv',
                'participants_le-p16-un-projet-a-base-de-riz.csv',
                'participants_project-pour-la-creation-de-la-capcobeer-visible-par-admin-seulement.csv',
                'participants_project-pour-la-force-visible-par-mauriau-seulement.csv',
                'participants_projet-a-venir.csv',
                'participants_projet-avec-questionnaire.csv',
                'participants_projet-avec-une-etape-de-participation-en-continue.csv',
                'participants_projet-de-loi-renseignement.csv',
                'participants_projet-sans-etapes-participatives.csv',
                'participants_projet-vide.csv',
                'participants_questions-responses.csv',
                'participants_qui-doit-conquerir-le-monde-visible-par-les-admins-seulement.csv',
                'participants_strategie-technologique-de-letat-et-services-publics.csv',
                'participants_transformation-numerique-des-relations.csv',
                'participants_un-avenir-meilleur-pour-les-nains-de-jardins-custom-access.csv',
            ],
        ];

        yield 'legacy users' => [
            'capco:export:legacyUsers',
            ['--delimiter' => ','],
            ['legacyUsers.csv'],
        ];

        yield 'event participants' => [
            'capco:export:events:participants',
            ['--delimiter' => ','],
            [
                'participants-event-with-registrations.csv',
                'participants-grenobleweb2015.csv',
            ],
        ];

        yield 'events' => [
            'capco:export:events',
            ['--delimiter' => ','],
            ['events.csv'],
        ];

        yield 'proposal analyses' => [
            'capco:export:analysis',
            ['--delimiter' => ','],
            [
                'project-budget-participatif-idf-analysis.csv',
                'project-project-analyse-analysis.csv',
                'project-projet-avec-administrateur-de-projet-analysis.csv',
                'project-projet-avec-administrateur-de-projet-analysis-project-admin.csv',
            ],
        ];

        yield 'proposal decisions' => [
            'capco:export:analysis',
            ['--delimiter' => ',', '--only-decisions' => true],
            [
                'project-budget-participatif-idf-decision.csv',
                'project-project-analyse-decision.csv',
                'project-projet-avec-administrateur-de-projet-decision.csv',
                'project-projet-avec-administrateur-de-projet-decision-project-admin.csv',
            ],
        ];

        yield 'mediator proposal votes' => [
            'capco:export:projects-mediators-proposals-votes',
            ['projectId' => 'project6', '--delimiter' => ','],
            ['mediators_proposals_votes_budget-participatif-rennes.csv'],
        ];
    }

    /**
     * @param array<string, bool|string> $arguments
     */
    private function executeCommand(string $commandName, array $arguments = []): CommandTester
    {
        $commandTester = $this->createCommandTester(commandName: $commandName);
        $commandTester->execute(input: $arguments);

        return $commandTester;
    }

    /** @param list<string> $expectedFiles */
    private function assertExportedFilesMatchSnapshots(array $expectedFiles): void
    {
        foreach ($expectedFiles as $expectedFile) {
            $exportPath = self::EXPORT_DIRECTORY . '/' . $expectedFile;

            self::assertFileEquals(self::SNAPSHOT_DIRECTORY . '/' . $expectedFile, $exportPath);
        }
    }
}
