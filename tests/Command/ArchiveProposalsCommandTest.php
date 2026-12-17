<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ProposalArchivedUnitTime;
use Symfony\Component\Console\Command\Command;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Runs the CLI and reloads the proposals within a rolled-back transaction.
 */
final class ArchiveProposalsCommandTest extends DatabaseCommandTestCase
{
    private const PROPOSAL_ID = 'proposalArchivingStepNotArchived';

    public function testArchivesExpiredPublishedProposalBelowThreshold(): void
    {
        $this->runArchiving();

        self::assertTrue($this->getProposal()->isArchived());
    }

    public function testArchivesAtThresholdOnlyAfterDeadline(): void
    {
        $this->getProposal(id: 'petitionThresholdReached')->setPublishedAt(publishedAt: new \DateTime(datetime: '-11 years'));
        $this->getProposal(id: 'petitionAlmostReached')->setPublishedAt(publishedAt: new \DateTime());

        $this->runArchiving();

        self::assertTrue($this->getProposal(id: 'petitionThresholdReached')->isArchived());
        self::assertFalse($this->getProposal(id: 'petitionAlmostReached')->isArchived());
    }

    public function testLaterSelectionProtectsExpiredPetitionsRegardlessOfSupport(): void
    {
        $this->getProposal(id: 'petitionInProgress')->setPublishedAt(publishedAt: new \DateTime(datetime: '-11 years'));

        $this->runArchiving();

        self::assertFalse($this->getProposal(id: 'petitionInProgress')->isArchived());
        self::assertFalse($this->getProposal(id: 'petitionDeadlineReached')->isArchived());
    }

    public function testSelectionUsesItsOwnDeadlineUnlessSelectedAgain(): void
    {
        $petition = $this->getProposal(id: 'petitionDeadlineReached');
        $selection = $petition->getSelections()->first();
        self::assertInstanceOf(Selection::class, $selection);
        $review = $selection->getSelectionStep();
        $review->setVoteThreshold(voteThreshold: 10);
        $review->setProposalArchivedTime(proposalArchivedTime: 10);
        $review->setProposalArchivedUnitTime(proposalArchivedUnitTime: ProposalArchivedUnitTime::DAYS);
        $selection->setCreatedAt(createdAt: new \DateTime());
        foreach ($this->getProposal(id: 'petitionInProgress')->getSelections() as $otherSelection) {
            $otherSelection->setCreatedAt(createdAt: new \DateTime(datetime: '-15 days'));
        }

        $this->runArchiving();

        $petition = $this->getProposal(id: 'petitionDeadlineReached');
        self::assertFalse($petition->isArchived());
        $petition->getSelections()->first()->setCreatedAt(createdAt: new \DateTime(datetime: '-15 days'));

        $this->runArchiving();

        self::assertTrue($this->getProposal(id: 'petitionDeadlineReached')->isArchived());
        self::assertFalse($this->getProposal(id: 'petitionInProgress')->isArchived());
    }

    /**
     * @dataProvider trashStatuses
     */
    public function testPreservesTrashStatusAndReason(string $status): void
    {
        $proposal = $this->getProposal();
        $proposal->setTrashedStatus(status: $status);
        $proposal->setTrashedReason(trashedReason: 'Duplicate proposal');
        $proposal->setTrashedAt(trashedAt: new \DateTime(datetime: '2023-07-06'));

        $this->runArchiving();
        $stored = $this->getProposal();

        self::assertFalse($stored->isArchived());
        self::assertSame($status, $stored->getTrashedStatus());
        self::assertSame('Duplicate proposal', $stored->getTrashedReason());
        self::assertSame('2023-07-06', $stored->getTrashedAt()?->format(format: 'Y-m-d'));
    }

    /** @return iterable<string, array{string}> */
    public static function trashStatuses(): iterable
    {
        yield 'visible' => [Trashable::STATUS_VISIBLE];

        yield 'hidden' => [Trashable::STATUS_INVISIBLE];
    }

    public function testPreservesDraft(): void
    {
        $this->getProposal()->setDraft(draft: true);

        $this->runArchiving();
        $stored = $this->getProposal();

        self::assertFalse($stored->isArchived());
        self::assertTrue($stored->isDraft());
    }

    public function testPreservesDeletion(): void
    {
        $this->getProposal()->setDeletedAt(deletedAt: new \DateTime(datetime: '2023-07-06'));

        $this->runArchiving();

        $deleted = $this->entityManager->getConnection()->fetchOne(
            query: 'SELECT COUNT(*) FROM proposal WHERE id = ? AND deleted_at IS NOT NULL AND is_archived = 0',
            params: [self::PROPOSAL_ID]
        );
        self::assertSame(1, (int) $deleted);
    }

    public function testSkipsMissingPublicationDate(): void
    {
        $this->entityManager->getConnection()->update(
            table: 'proposal',
            data: ['publishedAt' => null],
            criteria: ['id' => self::PROPOSAL_ID]
        );

        $this->runArchiving();

        self::assertFalse($this->getProposal()->isArchived());
    }

    public function testSkipsUnpublishedProposal(): void
    {
        $this->getProposal()->unpublish();

        $this->runArchiving();

        self::assertFalse($this->getProposal()->isArchived());
    }

    public function testArchivesAnExpiredSelectionWithEnoughOnlineVotes(): void
    {
        $step = $this->entityManager->find(className: SelectionStep::class, id: 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setProposalArchivedTime(proposalArchivedTime: 1);
        $step->setVoteThreshold(voteThreshold: 1);

        $this->runArchiving();

        self::assertTrue($this->getProposal(id: 'proposal3')->isArchived());
        self::assertFalse($this->getProposal(id: 'proposal2')->isArchived(), 'Selected again in selectionstep2');
    }

    private function runArchiving(): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();
        $tester = $this->createCommandTester(commandName: 'capco:archiving-proposals');
        self::assertSame(Command::SUCCESS, $tester->execute(input: []), $tester->getDisplay());
        $this->entityManager->clear();
    }

    private function getProposal(string $id = self::PROPOSAL_ID): Proposal
    {
        $proposal = $this->entityManager->getRepository(Proposal::class)->find(id: $id);
        self::assertInstanceOf(Proposal::class, $proposal);

        return $proposal;
    }
}
