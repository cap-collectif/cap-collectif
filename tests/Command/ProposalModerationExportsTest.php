<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Command\CreateCsvFromProposalStepCommand;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * @internal
 *
 * @coversNothing
 */
final class ProposalModerationExportsTest extends DatabaseCommandTestCase
{
    private const EXPORT_DIRECTORY = __DIR__ . '/../../public/export';
    private const MODERATED_AT = '2026-11-21 10:30:00';
    private const MODERATOR_EMAIL = 'admin@test.com';
    private const REFUSAL_REASON = 'The proposal does not meet the eligibility criteria.';
    private const PENDING_PROPOSAL_TITLE = "Mon projet local en tant qu'association avec RNA";

    /** @var array<string, array{bool, string}> */
    private array $backedUpExports = [];

    private ?TokenInterface $previousToken = null;

    private ?string $reindexedProposalId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->entityManager->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);

        $tokenStorage = self::getContainer()->get(id: 'security.token_storage');
        $this->previousToken = $tokenStorage->getToken();
        $tokenStorage->setToken(new UsernamePasswordToken(user: $admin, firewallName: 'main', roles: $admin->getRoles()));

        $this->prepareModerationTraceFixtures(admin: $admin);
        $this->indexModerationFixture();
    }

    protected function tearDown(): void
    {
        self::getContainer()->get(id: 'security.token_storage')->setToken($this->previousToken);
        $filesystem = new Filesystem();

        foreach ($this->backedUpExports as $path => [$existed, $contents]) {
            if ($existed) {
                file_put_contents(filename: $path, data: $contents);

                continue;
            }

            $filesystem->remove(files: $path);
        }

        $reindexedProposalId = $this->reindexedProposalId;

        parent::tearDown();

        if ($reindexedProposalId) {
            self::bootKernel();
            $indexer = self::getContainer()->get(id: 'test.identity_search_indexer');
            self::assertInstanceOf(Indexer::class, $indexer);
            $indexer->index(entityFQN: Proposal::class, identifier: $reindexedProposalId);
            $indexer->finishBulk();
            self::ensureKernelShutdown();
        }
    }

    public static function featureFlagOverrides(): array
    {
        return [Manager::export => true];
    }

    public function testCollectAndSelectionFullExportIncludesModerationTrace(): void
    {
        $step = $this->proposal(id: 'proposalIdf1')->getStep();
        self::assertInstanceOf(AbstractStep::class, $step);
        $filePathResolver = self::getContainer()->get(id: ContributionsFilePathResolver::class);
        self::assertInstanceOf(ContributionsFilePathResolver::class, $filePathResolver);

        foreach ([
            $filePathResolver->getFullExportPath(step: $step),
            $filePathResolver->getRestrictedFullExportPath(step: $step),
            $filePathResolver->getSimplifiedExportPath(step: $step),
            $filePathResolver->getGroupedExportPath(step: $step),
        ] as $path) {
            $this->backupExport(path: $path);
        }

        $commandTester = $this->createCommandTester(commandName: 'capco:export:collect-selection:contributions');
        $commandTester->execute(input: [
            '--stepId' => $step->getId(),
            '--delimiter' => ',',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $rowsByTitle = $this->proposalRows(path: $filePathResolver->getFullExportPath(step: $step));
        $this->assertModerationTraceRows(
            rowsByTitle: $rowsByTitle,
            moderatedByColumn: 'Modéré par',
            trashedReasonColumn: 'export_proposal_trashed_reason'
        );
        self::assertArrayHasKey(self::PENDING_PROPOSAL_TITLE, $rowsByTitle);
        self::assertSame(
            self::getContainer()->get(id: 'translator')->trans('export_proposal_publication_status_moderated'),
            $rowsByTitle[self::PENDING_PROPOSAL_TITLE]['export_proposal_publication_status']
        );
        $restrictedRows = $this->proposalRows(path: $filePathResolver->getRestrictedFullExportPath(step: $step));
        $this->assertPendingProposalIsNotExported(rowsByTitle: $restrictedRows);
        self::assertArrayHasKey('Mon grand projet', $restrictedRows);
        self::assertArrayHasKey("Mon projet local en tant qu'entreprise", $restrictedRows);
        self::assertStringNotContainsString(self::PENDING_PROPOSAL_TITLE, (string) file_get_contents(filename: $filePathResolver->getRestrictedFullExportPath(step: $step)));
        foreach ([$filePathResolver->getSimplifiedExportPath(step: $step), $filePathResolver->getGroupedExportPath(step: $step)] as $path) {
            $this->assertPendingProposalIsNotExported(rowsByTitle: $this->proposalRows(path: $path));
        }
    }

    public function testFullExportIncludesPendingProposalWithoutAnAuthor(): void
    {
        $pending = $this->proposal(id: 'proposalIdf4');
        $step = $pending->getStep();
        self::assertInstanceOf(AbstractStep::class, $step);
        $pending->setAuthor(author: null)->setParticipant(participant: null);
        $this->entityManager->flush();

        $paths = self::getContainer()->get(id: ContributionsFilePathResolver::class);
        self::assertInstanceOf(ContributionsFilePathResolver::class, $paths);
        foreach ([$paths->getFullExportPath(step: $step), $paths->getRestrictedFullExportPath(step: $step), $paths->getSimplifiedExportPath(step: $step), $paths->getGroupedExportPath(step: $step)] as $path) {
            $this->backupExport(path: $path);
        }
        $command = $this->createCommandTester(commandName: 'capco:export:collect-selection:contributions');
        $command->execute(input: ['--stepId' => $step->getId(), '--delimiter' => ',']);
        self::assertSame(0, $command->getStatusCode(), $command->getDisplay());

        $rows = $this->proposalRows(path: $paths->getFullExportPath(step: $step));
        self::assertArrayHasKey(self::PENDING_PROPOSAL_TITLE, $rows);
        self::assertSame('', $rows[self::PENDING_PROPOSAL_TITLE]['export_proposal_author_email']);
        $fullCsv = (string) file_get_contents(filename: $paths->getFullExportPath(step: $step));
        self::assertStringContainsString('post18', $fullCsv);
        self::assertStringNotContainsString('post18', (string) file_get_contents(filename: $paths->getRestrictedFullExportPath(step: $step)));
        $this->assertPendingProposalIsNotExported(rowsByTitle: $this->proposalRows(path: $paths->getSimplifiedExportPath(step: $step)));
        $this->assertPendingProposalIsNotExported(rowsByTitle: $this->proposalRows(path: $paths->getGroupedExportPath(step: $step)));
    }

    public function testLegacyProposalStepExportIncludesModerationTrace(): void
    {
        $project = $this->entityManager->getRepository(Project::class)->find(id: 'projectIdf');
        self::assertInstanceOf(Project::class, $project);

        foreach ($project->getSteps() as $projectAbstractStep) {
            $step = $projectAbstractStep->getStep();
            if ($step instanceof AbstractStep) {
                $this->backupExport(path: self::EXPORT_DIRECTORY . '/' . CreateCsvFromProposalStepCommand::getFilename(selectionStep: $step));
            }
        }

        $commandTester = $this->createCommandTester(commandName: 'capco:export:proposalStep');
        $commandTester->execute(input: [
            'projectId' => $project->getId(),
            '--delimiter' => ',',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $step = $this->proposal(id: 'proposalIdf1')->getStep();
        self::assertInstanceOf(AbstractStep::class, $step);
        $rowsByTitle = $this->proposalRows(path: self::EXPORT_DIRECTORY . '/' . CreateCsvFromProposalStepCommand::getFilename(selectionStep: $step));

        $this->assertModerationTraceRows(rowsByTitle: $rowsByTitle, moderatedByColumn: 'proposal_moderatedBy', trashedReasonColumn: 'proposal_trashedReason');
        $this->assertPendingProposalIsNotExported(rowsByTitle: $rowsByTitle);
    }

    public function testAnalysisExportIncludesModerationTrace(): void
    {
        foreach ([
            'project-budget-participatif-idf-analysis.csv',
            'project-project-analyse-analysis.csv',
            'project-projet-avec-administrateur-de-projet-analysis.csv',
            'project-projet-avec-administrateur-de-projet-analysis-project-admin.csv',
        ] as $filename) {
            $this->backupExport(path: self::EXPORT_DIRECTORY . '/' . $filename);
        }

        $commandTester = $this->createCommandTester(commandName: 'capco:export:analysis');
        $commandTester->execute(input: ['--delimiter' => ',']);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $rowsByTitle = $this->proposalRows(path: self::EXPORT_DIRECTORY . '/project-budget-participatif-idf-analysis.csv');

        $this->assertModerationTraceRows(rowsByTitle: $rowsByTitle, moderatedByColumn: 'proposal_moderatedBy', trashedReasonColumn: 'proposal_trashedReason');
        $this->assertPendingProposalIsNotExported(rowsByTitle: $rowsByTitle);
    }

    private function prepareModerationTraceFixtures(User $admin): void
    {
        $moderatedAt = new \DateTime(datetime: self::MODERATED_AT);
        $published = $this->proposal(id: 'proposalIdf1');
        $published
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setModeratedBy(moderatedBy: $admin)
            ->setModeratedAt(moderatedAt: $moderatedAt)
        ;

        $refused = $this->proposal(id: 'proposalIdf2');
        $refused
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setModeratedBy(moderatedBy: $admin)
            ->setModeratedAt(moderatedAt: $moderatedAt)
            ->setTrashedStatus(status: Trashable::STATUS_VISIBLE)
            ->setTrashedAt($moderatedAt)
            ->setTrashedReason(self::REFUSAL_REASON)
        ;

        $nonModerated = $this->proposal(id: 'proposalIdf3');
        $nonModerated
            ->setRequiresPriorModeration(requiresPriorModeration: false)
            ->setModeratedBy(moderatedBy: null)
            ->setModeratedAt(moderatedAt: null)
        ;

        $pending = $this->proposal(id: 'proposalIdf4');
        $pending
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setDraft(draft: false)
            ->setTrashedStatus(status: null)
            ->setDeletedAt(null)
            ->setIsArchived(false)
        ;

        $this->entityManager->flush();
        $this->entityManager->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET published = 0, publishedAt = NULL WHERE id = :id',
            params: ['id' => $pending->getId()]
        );
        $this->entityManager->clear();
    }

    private function indexModerationFixture(): void
    {
        $pending = $this->proposal(id: 'proposalIdf4');
        $indexer = self::getContainer()->get(id: 'test.identity_search_indexer');
        self::assertInstanceOf(Indexer::class, $indexer);
        $indexer->indexResolvedObject(entityFQN: Proposal::class, identifier: $pending->getId(), object: $pending);
        $indexer->finishBulk();
        $indexedProposal = $indexer->getIndex()->getDocument(id: 'proposal:' . $pending->getId())->getData();
        self::assertTrue($indexedProposal['requiresPriorModeration']);
        self::assertArrayNotHasKey('requiresPriorModerationAfterEmailConfirmation', $indexedProposal);
        self::assertFalse($indexedProposal['published']);
        self::assertFalse($indexedProposal['draft']);
        self::assertFalse($indexedProposal['trashed']);
        self::assertFalse($indexedProposal['archived']);
        $dataLoader = self::getContainer()->get(id: ProposalFormProposalsDataLoader::class);
        $dataLoader->invalidate($pending->getProposalForm());
        $this->reindexedProposalId = $pending->getId();
    }

    private function proposal(string $id): Proposal
    {
        $proposal = $this->entityManager->getRepository(Proposal::class)->find(id: $id);
        self::assertInstanceOf(Proposal::class, $proposal);

        return $proposal;
    }

    private function backupExport(string $path): void
    {
        if (isset($this->backedUpExports[$path])) {
            return;
        }

        $existed = file_exists(filename: $path);
        $contents = $existed ? file_get_contents(filename: $path) : '';
        self::assertIsString($contents);

        $this->backedUpExports[$path] = [$existed, $contents];
    }

    /** @return array<string, array<string, string>> */
    private function proposalRows(string $path): array
    {
        $handle = fopen(filename: $path, mode: 'r');
        self::assertNotFalse($handle);

        try {
            $headers = fgetcsv(stream: $handle);
            $headers[0] = preg_replace(pattern: '/^\xEF\xBB\xBF/', replacement: '', subject: (string) $headers[0]) ?? $headers[0];
            $titleColumn = \in_array(needle: 'proposal_title', haystack: $headers, strict: true)
                ? 'proposal_title'
                : 'export_proposal_title';

            /** @var array<string, array<string, string>> $rowsByTitle */
            $rowsByTitle = [];
            while (false !== ($row = fgetcsv(stream: $handle))) {
                /** @var array<string, string> $normalized */
                $normalized = array_combine(keys: $headers, values: $row);
                if ('' === $normalized[$titleColumn]) {
                    continue;
                }

                $rowsByTitle[$normalized[$titleColumn]] = $normalized;
            }

            return $rowsByTitle;
        } finally {
            fclose(stream: $handle);
        }
    }

    /** @param array<string, array<string, string>> $rowsByTitle */
    private function assertModerationTraceRows(
        array $rowsByTitle,
        string $moderatedByColumn,
        string $trashedReasonColumn
    ): void {
        $published = $rowsByTitle['Mon grand projet'];
        self::assertArrayHasKey($moderatedByColumn, $published, implode(separator: ', ', array: array_keys(array: $published)));
        self::assertArrayNotHasKey('Modéré le', $published);
        self::assertArrayNotHasKey('proposal_moderatedAt', $published);
        self::assertSame(self::MODERATOR_EMAIL, $published[$moderatedByColumn]);

        $refused = $rowsByTitle["Mon projet local en tant qu'entreprise"];
        self::assertSame(self::MODERATOR_EMAIL, $refused[$moderatedByColumn]);
        self::assertSame(self::REFUSAL_REASON, $refused[$trashedReasonColumn]);

        $nonModerated = $rowsByTitle["Mon projet local en tant qu'association avec SIRET"];
        self::assertSame('', $nonModerated[$moderatedByColumn]);
    }

    /** @param array<string, array<string, string>> $rowsByTitle */
    private function assertPendingProposalIsNotExported(array $rowsByTitle): void
    {
        self::assertArrayNotHasKey(self::PENDING_PROPOSAL_TITLE, $rowsByTitle);
    }
}
