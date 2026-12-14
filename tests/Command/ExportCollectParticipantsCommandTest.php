<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\ProposalCollectVote;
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
class ExportCollectParticipantsCommandTest extends KernelTestCase
{
    use CommandTestTrait;

    final public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/collect';
    final public const EXPECTED_FILE_NAMES = [
        'participants_bp-avec-vote-classement_collecte-avec-vote-classement-limite',
        'participants_appel-a-projets_collecte-des-propositions-avec-vote-simple',
        'participants_questions-responses_collecte-des-questions-chez-youpie',
        'participants_budget-participatif-idf-3_collecte-vote-par-sms',
        'participants_projet-pour-consolider-les-exports_etape-de-depot-des-exports',
    ];
    final public const FULL_SUFFIX = '.csv';
    final public const SIMPLIFIED_SUFFIX = '_simplified.csv';
    final public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/collect';
    final public const COMMAND = 'capco:export:collect:participants';
    private const BUDGET_PARTICIPATIF_RENNES_COLLECT_STEP_ID = 'collectstep1';
    private const BUDGET_PARTICIPATIF_RENNES_COLLECT_SIMPLIFIED_EXPORT
        = 'participants_budget-participatif-rennes_collecte-des-propositions_simplified.csv';
    private const BUDGET_PARTICIPATIF_RENNES_COLLECT_FULL_EXPORT
        = 'participants_budget-participatif-rennes_collecte-des-propositions.csv';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testSimplifiedExportExcludesUsersWithOnlyDraftOrTrashedProposals(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND, outputDirs: [self::OUTPUT_DIRECTORY], customOptions: [
            '--stepId' => self::BUDGET_PARTICIPATIF_RENNES_COLLECT_STEP_ID,
        ]);

        $this->assertArrayHasKey(self::BUDGET_PARTICIPATIF_RENNES_COLLECT_SIMPLIFIED_EXPORT, $actualOutputs);
        $this->assertArrayHasKey(self::BUDGET_PARTICIPATIF_RENNES_COLLECT_FULL_EXPORT, $actualOutputs);

        $simplifiedExport = $actualOutputs[self::BUDGET_PARTICIPATIF_RENNES_COLLECT_SIMPLIFIED_EXPORT];
        $fullExport = $actualOutputs[self::BUDGET_PARTICIPATIF_RENNES_COLLECT_FULL_EXPORT];

        $this->assertIsString($simplifiedExport);
        $this->assertIsString($fullExport);

        $this->assertStringNotContainsString('userSpyl,spyl,aurelien@cap-collectif.com', $simplifiedExport);
        $this->assertStringContainsString('userSpyl,spyl,aurelien@cap-collectif.com', $fullExport);
    }

    public function testSimplifiedExportIncludesParticipantProposalAuthors(): void
    {
        $this->emptyOutputDirectory();

        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $connection = $em->getConnection();
        $connection->beginTransaction();

        try {
            $proposal = $em->getRepository('CapcoAppBundle:Proposal')->find('proposal1');
            $proposal->setTrashedStatus(null);
            $em->flush();

            $actualOutputs = $this->executeCommand(name: self::COMMAND, outputDirs: [self::OUTPUT_DIRECTORY], customOptions: [
                '--stepId' => self::BUDGET_PARTICIPATIF_RENNES_COLLECT_STEP_ID,
            ]);

            $this->assertArrayHasKey(self::BUDGET_PARTICIPATIF_RENNES_COLLECT_SIMPLIFIED_EXPORT, $actualOutputs);

            $simplifiedExport = $actualOutputs[self::BUDGET_PARTICIPATIF_RENNES_COLLECT_SIMPLIFIED_EXPORT];

            $this->assertIsString($simplifiedExport);
            $this->assertStringContainsString('participant1,JohnDoe,participant1@cap-collectif.com', $simplifiedExport);
            $this->assertStringNotContainsString("\n\n", $simplifiedExport);
        } finally {
            $connection->rollBack();
            $em->clear();
        }
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $fullFileNames = self::getCompletedFileNames(suffix: self::FULL_SUFFIX);
        $simplifiedFileNames = self::getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX);

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: array_merge($simplifiedFileNames, $fullFileNames));
    }

    public function testIfFileIsGeneratedIfAUserWasUpdated(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        $this->updateUser(id: 'user1');

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('participants_bp-avec-vote-classement_collecte-avec-vote-classement-limite_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('participants_bp-avec-vote-classement_collecte-avec-vote-classement-limite.csv', $commandTester->getDisplay());
        $this->assertSame(0, $code);

        $this->resetUserUpdatedAt(id: 'user1');
    }

    public function testIfFileIsGeneratedIfThereIsANewVote(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        $this->addVote(id: 'user1', collectStepId: 'collectQuestionVoteAvecClassement', proposalId: 'proposal18');

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('collecte-avec-vote-simple-limite-1_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('collecte-avec-vote-simple-limite-1', $commandTester->getDisplay());
        $this->assertSame(0, $code);

        $this->deleteVote(id: 'user1', collectStepId: 'collectQuestionVoteAvecClassement');
    }

    private function addVote(string $id, string $collectStepId, string $proposalId): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $user = $em->getRepository('CapcoUserBundle:User')->findOneBy(['id' => $id]);
        $collectStep = $em->getRepository('CapcoAppBundle:Steps\CollectStep')->findOneBy(['id' => $collectStepId]);
        $proposal = $em->getRepository('CapcoAppBundle:Proposal')->findOneBy(['id' => $proposalId]);

        $vote = new ProposalCollectVote();
        $vote->setUser(author: $user);
        $vote->setCollectStep(collectStep: $collectStep);
        $vote->setProposal(proposal: $proposal);
        $vote->setCreatedAt(createdAt: new \DateTime(datetime: '+ 1 day'));
        $vote->setIsAccounted(isAccounted: true);

        $em->persist($vote);
        $em->flush();
    }

    private function deleteVote(string $id, string $collectStepId): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $user = $em->getRepository('CapcoUserBundle:User')->findOneBy(['id' => $id]);
        $vote = $em->getRepository('CapcoAppBundle:ProposalCollectVote')->findOneBy(['user' => $user, 'collectStep' => $collectStepId]);

        $em->remove($vote);
        $em->flush();
    }
}
