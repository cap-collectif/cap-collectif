<?php

namespace Capco\Tests\Participant\Functional;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason HTTP reconciliation verifies persisted ballots and replay; indexation is replaced at its external boundary.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class VoteReconciliationTest extends ParticipantWebTestCase
{
    private bool $indexationFails = false;

    /** @dataProvider identities */
    public function testPersistedMergeIsIdempotentAndPreservesProposals(string $type, bool $toUser): void
    {
        [$step, $source, $target, $votes, $proposals] = $this->ballots(type: $type, toUser: $toUser);
        $duplicateVoteId = $votes[1]->getId();
        $sourceId = $source->getId();
        $targetId = $target->getId();
        $titles = [];

        foreach ($proposals as $key => $proposal2) {
            $titles[$key] = $proposal2->getTitle();
        }
        $this->participationCookies(participant: $source);
        $result = $this->confirmPhone(participant: $source);
        self::assertNull($result['errorCode']);
        self::assertSame($toUser ? 'USER_AUTHENTICATED' : 'PARTICIPANT_MERGED', $result['reconciliationMode']);
        $this->em->clear();
        $step = $this->em->find(className: $step::class, id: $step->getId());
        $target = $this->em->find(className: $target::class, id: $targetId);
        self::assertNull($this->em->find(className: Participant::class, id: $sourceId));

        /** @var ProposalCollectVoteRepository|ProposalSelectionVoteRepository $repository */
        $repository = $this->em->getRepository($votes[0]::class);
        $criteria = ['collect' === $type ? 'collectStep' : 'selectionStep' => $step];
        $this->assertViewer(authenticated: $toUser, accountId: $toUser ? $targetId : null);
        $targetCriteria = $criteria + [$toUser ? 'user' : 'participant' => $target];
        self::assertCount(3, $repository->findBy(criteria: $targetCriteria));
        self::assertCount(0, $repository->findBy(criteria: $criteria + ['participant' => $sourceId]));
        self::assertNull($repository->find(id: $duplicateVoteId), 'The duplicate target vote is removed.');
        foreach ($proposals as $index => $proposal) {
            self::assertSame($titles[$index], $this->em->find(className: Proposal::class, id: $proposal->getId())->getTitle());
        }

        /** @var list<ProposalCollectVote|ProposalSelectionVote> $persistedVotes */
        $persistedVotes = $repository->findBy(criteria: $targetCriteria);
        $actualProposals = [];

        foreach ($persistedVotes as $key => $vote2) {
            $actualProposals[$key] = $vote2->getProposal()->getId();
        }
        $expectedProposals = [];

        foreach ($proposals as $key => $proposal2) {
            $expectedProposals[$key] = $proposal2->getId();
        }
        sort(array: $actualProposals);
        sort(array: $expectedProposals);
        self::assertSame($expectedProposals, $actualProposals);
        foreach ($persistedVotes as $vote) {
            self::assertSame($toUser ? $targetId : null, $vote->getUser()?->getId());
            self::assertSame($toUser ? null : $targetId, $vote->getParticipant()?->getId());
        }
        $ids = [];

        foreach ($persistedVotes as $key => $vote2) {
            $ids[$key] = $vote2->getId();
        }
        // Replaying the same token through HTTP must not change the established ballot.
        $token = base64_encode(string: $source->getToken());
        $replay = $this->graphResponse(query: 'mutation($input: VerifyParticipantPhoneNumberInput!) { verifyParticipantPhoneNumber(input: $input) { errorCode reconciliationMode } }', variables: ['input' => ['token' => $token, 'code' => '123456']]);
        if ($toUser) {
            self::assertSame(['verifyParticipantPhoneNumber'], $replay['errors'][0]['path']);
            self::assertSame('Participant not found.', $replay['errors'][0]['message']);
            self::assertNull($replay['data']['verifyParticipantPhoneNumber']);
        } else {
            self::assertSame('PHONE_ALREADY_CONFIRMED', $replay['data']['verifyParticipantPhoneNumber']['errorCode']);
        }
        $this->em->clear();

        /** @var list<ProposalCollectVote|ProposalSelectionVote> $replayedVotes */
        $replayedVotes = $repository->findBy(criteria: $targetCriteria);
        $replayedIds = [];

        foreach ($replayedVotes as $key => $vote2) {
            $replayedIds[$key] = $vote2->getId();
        }
        sort(array: $ids);
        sort(array: $replayedIds);
        self::assertSame($ids, $replayedIds);
    }

    /** @dataProvider identities */
    public function testCharacterizationGapIndexationFailureLeavesPartialPersistedReconciliation(string $type, bool $toUser): void
    {
        [$step, $source, $target, $votes] = $this->ballots(type: $type, toUser: $toUser);
        $sourceId = $source->getId();
        $targetId = $target->getId();
        $ids = [];

        foreach ($votes as $key => $vote2) {
            $ids[$key] = $vote2->getId();
        }
        $this->indexationFails = true;
        $this->participationCookies(participant: $source);
        $result = $this->graphResponse(query: 'mutation($input: VerifyParticipantPhoneNumberInput!) { verifyParticipantPhoneNumber(input: $input) { errorCode reconciliationMode } }', variables: ['input' => ['token' => base64_encode(string: $source->getToken()), 'code' => '123456']]);

        self::assertSame(['verifyParticipantPhoneNumber'], $result['errors'][0]['path']);
        self::assertSame('Internal server Error', $result['errors'][0]['message']);
        self::assertNull($result['data']['verifyParticipantPhoneNumber']);
        $this->em->clear();

        /** @var ProposalCollectVoteRepository|ProposalSelectionVoteRepository $repository */
        $repository = $this->em->getRepository($votes[0]::class);
        // The workflow reports failure after deleting the duplicate; it does not roll back SQL.
        self::assertNull($repository->find(id: $ids[1]));
        foreach ([0, 2, 3] as $index) {
            $vote = $repository->find(id: $ids[$index]);
            self::assertNotNull($vote);
            self::assertSame(0 === $index && $toUser ? $targetId : null, $vote->getUser()?->getId());
            self::assertSame(0 === $index ? ($toUser ? null : $targetId) : $sourceId, $vote->getParticipant()?->getId());
        }
        $persistedSource = $this->em->find(className: Participant::class, id: $sourceId);
        self::assertInstanceOf(Participant::class, $persistedSource);
        self::assertTrue($persistedSource->isPhoneConfirmed());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function identities(): iterable
    {
        foreach (['collect', 'selection'] as $type) {
            yield $type . ' to user' => [$type, true];

            yield $type . ' to participant' => [$type, false];
        }
    }

    protected function createIndexer(): Indexer
    {
        $indexer = $this->createStub(Indexer::class);
        $indexer->method('finishBulk')->willReturnCallback(function (): void {
            if ($this->indexationFails) {
                throw new \RuntimeException(message: 'Indexation failed');
            }
        });

        return $indexer;
    }

    /** @return array{CollectStep|SelectionStep, Participant, Participant|User, list<ProposalCollectVote|ProposalSelectionVote>, list<Proposal>} */
    private function ballots(string $type, bool $toUser): array
    {
        $email = $this->uniqueEmail();
        $source = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email)->setPhone(phone: '+33609988768');
        $target = $toUser ? $this->account(email: $email) : (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email);
        $target->setPhone(phone: '+33609988768')->setPhoneConfirmed(phoneConfirmed: true);
        $this->em->persist($source);
        $this->em->persist($target);
        $step = $this->em->getRepository('collect' === $type ? CollectStep::class : SelectionStep::class)->find(id: 'collect' === $type ? 'collectstep1' : 'selectionstep1');
        self::assertTrue($step instanceof CollectStep || $step instanceof SelectionStep);
        $step->setEndAt(endAt: null)->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'));
        $step->setVotesMin(votesMin: null)->setVotesLimit(limit: null)->setBudget(budget: null);
        $step->setVotesRanking(value: false);
        foreach ($step->getRequirements()->toArray() as $requirement) {
            $step->removeRequirement(requirement: $requirement);
        }
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));

        /** @var list<Proposal> $proposals */
        $proposals = $this->em->getRepository(Proposal::class)->findBy(criteria: ['id' => ['proposal1', 'proposal2', 'proposal3']], orderBy: ['id' => 'ASC']);
        self::assertCount(3, $proposals);
        $votes = [];
        foreach ([0, 1, 1, 2] as $index => $proposalIndex) {
            $vote = 'collect' === $type ? (new ProposalCollectVote())->setCollectStep(collectStep: $step) : (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step);
            $vote->setProposal(proposal: $proposals[$proposalIndex]);
            $vote->setContributor(contributor: $index < 2 ? $target : $source);
            $this->em->persist($vote);
            $votes[] = $vote;
        }
        $this->em->flush();

        return [$step, $source, $target, $votes, $proposals];
    }
}
