<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\Tests\Participant\Functional\ParticipantWebTestCase;
use Capco\UserBundle\Entity\User;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason HTTP reconciliation verifies persisted ballots, ownership, limits and ranking inside rolled-back SQL transactions.
 */
final class VotesReconcilierTest extends ParticipantWebTestCase
{
    /**
     * @dataProvider voteMerges
     *
     * @param list<string>       $targetProposals
     * @param list<string>       $sourceProposals
     * @param list<string>       $expected
     * @param array<string, int> $expectedPositions
     */
    public function testVoteMergeContracts(string $stepType, string $targetType, ?int $min, ?int $max, ?float $budget, bool $ranking, array $targetProposals, array $sourceProposals, array $expected, array $expectedPositions, bool $expectedAccounted): void
    {
        $step = $this->em->find(className: 'collect' === $stepType ? CollectStep::class : SelectionStep::class, id: 'collect' === $stepType ? 'collectstep1' : 'selectionstep1');
        self::assertTrue($step instanceof CollectStep || $step instanceof SelectionStep);
        $step->setTimeless(timeless: true);
        foreach ($step->getRequirements()->toArray() as $requirement) {
            $step->removeRequirement(requirement: $requirement);
        }
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
        $step->setVotesMin(votesMin: $min)->setVotesLimit(limit: $max)->setBudget(budget: $budget);
        $step->setVotesRanking(value: $ranking);
        $email = $this->uniqueEmail();
        $source = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email)->setPhone(phone: '+33609988766');
        $target = 'user' === $targetType ? $this->account(email: $email) : (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email);
        $target->setPhone(phone: '+33609988766')->setPhoneConfirmed(phoneConfirmed: true);
        $this->em->persist($source);
        $this->em->persist($target);
        $collect = $this->em->find(className: CollectStep::class, id: 'collectstep1');
        self::assertInstanceOf(CollectStep::class, $collect);
        $votes = [];
        $proposals = [];
        foreach (['target' => $targetProposals, 'source' => $sourceProposals] as $owner => $ids) {
            foreach ($ids as $position => $id) {
                $proposal = $proposals[$id] ??= (new Proposal())->setProposalForm(proposalForm: $collect->getProposalForm())->setTitle(title: 'Content ' . $id)->setEstimation(estimation: 'A' === $id ? 600 : 200);
                $vote = 'collect' === $stepType ? (new ProposalCollectVote())->setCollectStep(collectStep: $step) : (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step);
                $vote->setProposal(proposal: $proposal)->setPosition(position: $position);
                $vote->setContributor(contributor: 'target' === $owner ? $target : $source);
                $vote->setIsAccounted(isAccounted: null === $min || \count(value: $ids) >= $min);
                $this->em->persist($proposal);
                $this->em->persist($vote);
                $votes[] = $vote;
            }
        }
        $neighbor = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)));
        $neighborVote = 'collect' === $stepType ? (new ProposalCollectVote())->setCollectStep(collectStep: $step) : (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step);
        $neighborProposal = reset(array: $proposals);
        self::assertInstanceOf(Proposal::class, $neighborProposal);
        $neighborVote->setProposal(proposal: $neighborProposal)->setParticipant(participant: $neighbor)->setPosition(0);
        $this->em->persist($neighbor);
        $this->em->persist($neighborVote);
        $this->em->flush();
        $neighborId = $neighbor->getId();
        $neighborVoteId = $neighborVote->getId();
        $labels = [];
        foreach ($proposals as $label => $proposal) {
            $labels[$proposal->getId()] = $label;
        }
        $voteIds = [];

        foreach ($votes as $key => $vote2) {
            $voteIds[$key] = $vote2->getId();
        }
        $sourceId = $source->getId();
        $targetId = $target->getId();
        $voteClass = 'collect' === $stepType ? ProposalCollectVote::class : ProposalSelectionVote::class;
        $this->participationCookies(participant: $source);
        $this->em->clear();

        $result = $this->confirmPhone(participant: $source);

        self::assertNull($result['errorCode']);
        self::assertSame('user' === $targetType ? 'USER_AUTHENTICATED' : 'PARTICIPANT_MERGED', $result['reconciliationMode']);
        $this->em->clear();
        $persistedSource = $this->em->find(className: Participant::class, id: $sourceId);
        self::assertNull($persistedSource);
        $repository = $this->em->getRepository($voteClass);

        /** @var list<ProposalCollectVote|ProposalSelectionVote> $survivors */
        $survivors = $repository->findBy(criteria: ['id' => $voteIds]);
        $actual = [];

        foreach ($survivors as $key => $vote2) {
            $actual[$key] = $labels[$vote2->getProposal()->getId()];
        }
        sort(array: $actual);
        sort(array: $expected);
        self::assertSame($expected, $actual);
        foreach ($survivors as $vote) {
            self::assertSame($expectedAccounted, $vote->getIsAccounted());
            self::assertSame($target instanceof User ? $targetId : null, $vote->getUser()?->getId());
            self::assertSame($target instanceof Participant ? $targetId : null, $vote->getParticipant()?->getId());
        }
        if ($expectedPositions) {
            $actualPositions = [];
            foreach ($survivors as $vote) {
                $actualPositions[$labels[$vote->getProposal()->getId()]] = $vote->getPosition();
            }
            ksort(array: $expectedPositions);
            ksort(array: $actualPositions);
            self::assertSame($expectedPositions, $actualPositions);
        }
        foreach ($proposals as $id => $proposal) {
            self::assertSame('Content ' . $id, $this->em->find(className: Proposal::class, id: $proposal->getId())->getTitle());
        }
        $beforeReplay = [];

        foreach ($survivors as $key => $vote2) {
            $beforeReplay[$key] = [$vote2->getId(), $vote2->getPosition()];
        }
        if ($target instanceof User) {
            $this->logout();
            // Login replays the same participation cookie without recreating the source.
            $this->participationCookies(participant: $source);
            $this->login(email: $email);
        } else {
            self::assertSame('PHONE_ALREADY_CONFIRMED', $this->confirmPhone(participant: $source)['errorCode']);
        }
        $this->em->clear();

        /** @var list<ProposalCollectVote|ProposalSelectionVote> $replayedVotes */
        $replayedVotes = $repository->findBy(criteria: ['id' => $voteIds]);
        $afterReplay = [];

        foreach ($replayedVotes as $key => $vote2) {
            $afterReplay[$key] = [$vote2->getId(), $vote2->getPosition()];
        }
        sort(array: $beforeReplay);
        sort(array: $afterReplay);
        self::assertSame($beforeReplay, $afterReplay);
        $retainedNeighborVote = $repository->find(id: $neighborVoteId);
        self::assertNotNull($retainedNeighborVote);
        self::assertSame($neighborId, $retainedNeighborVote->getParticipant()?->getId());
        self::assertNull($retainedNeighborVote->getUser());
        self::assertSame(0, $retainedNeighborVote->getPosition());
        self::assertSame($neighborVote->getProposal()->getId(), $retainedNeighborVote->getProposal()->getId());
    }

    /** @return iterable<string, array{string, string, ?int, ?int, ?float, bool, list<string>, list<string>, list<string>, array<string, int>, bool}> */
    public static function voteMerges(): iterable
    {
        $cases = [
            'unrestricted union and duplicate' => [null, null, null, false, ['A', 'B'], ['B', 'C'], ['A', 'B', 'C']],
            'empty target' => [null, null, null, false, [], ['A', 'B'], ['A', 'B']],
            'empty source' => [null, null, null, false, ['A'], [], ['A']],
            'source reaches maximum first' => [2, 2, null, false, ['A'], ['B', 'C'], ['B', 'C']],
            'target already at maximum' => [2, 3, null, false, ['A', 'B', 'C'], ['D'], ['A', 'B', 'C']],
            'both reach maximum' => [2, 2, null, false, ['A', 'B'], ['C', 'D'], ['A', 'B']],
            'both meet minimum within limit' => [2, 5, null, false, ['A', 'B'], ['C', 'D'], ['A', 'B', 'C', 'D']],
            'duplicates count once for limit' => [2, 4, null, false, ['A', 'B'], ['B', 'C'], ['A', 'B', 'C']],
            'union exceeds maximum' => [2, 3, null, false, ['A', 'B'], ['C', 'D'], ['A', 'B']],
            'budget exceeded with minimum' => [2, 5, 1000.0, false, ['A', 'B'], ['C', 'D'], ['A', 'B']],
            'budget equality' => [2, 4, 1000.0, false, ['A', 'B'], ['B', 'C'], ['A', 'B', 'C']],
            'budget exceeded without minimum' => [null, null, 700.0, false, ['A'], ['B'], ['A']],
            'ranking preserves established ballot' => [2, 4, null, true, ['A', 'B'], ['C', 'D'], ['A', 'B'], ['A' => 0, 'B' => 1]],
            'ranking adopts first complete ballot' => [2, 4, null, true, ['A'], ['C', 'D'], ['C', 'D'], ['C' => 0, 'D' => 1]],
            'ranking transfers duplicate position' => [null, 4, null, true, ['A', 'B'], ['B', 'C'], ['A', 'B', 'C'], ['A' => 0, 'B' => 1, 'C' => 2]],
            'CharacterizationGap new ranked votes share position' => [null, 4, null, true, ['A'], ['C', 'D'], ['A', 'C', 'D'], ['A' => 0, 'C' => 1, 'D' => 1]],
            'CharacterizationGap maximum without minimum can be exceeded' => [null, 3, null, false, ['A', 'B'], ['C', 'D'], ['A', 'B', 'C', 'D']],
            'minimum not reached combines partial ballots' => [3, 5, null, false, ['A'], ['B'], ['A', 'B'], [], false],
            'merged ballots reach minimum' => [2, 5, null, false, ['A'], ['B'], ['A', 'B']],
            'duplicate does not reach minimum' => [2, 5, null, false, ['A'], ['A'], ['A'], [], false],
        ];
        foreach (['collect', 'selection'] as $step) {
            foreach (['user', 'participant'] as $target) {
                foreach ($cases as $name => $case) {
                    yield $step . '/' . $target . ': ' . $name => [$step, $target, $case[0], $case[1], $case[2], $case[3], $case[4], $case[5], $case[6], $case[7] ?? [], $case[8] ?? true];
                }
            }
        }
    }

    /** @dataProvider stepGates */
    public function testLoginReconciliationOutcomeAndPersistedVotes(bool $closed, bool $matching): void
    {
        $email = $this->uniqueEmail();
        $source = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email);
        $target = $this->account(email: $matching ? $email : $this->uniqueEmail());
        $step = $this->em->find(className: SelectionStep::class, id: 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setTimeless(timeless: false)->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'))->setEndAt(endAt: $closed ? new \DateTime(datetime: '2020-01-02') : null);
        foreach ($step->getRequirements()->toArray() as $requirement) {
            $step->removeRequirement(requirement: $requirement);
        }
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal1');
        self::assertInstanceOf(Proposal::class, $proposal);
        $title = $proposal->getTitle();
        $vote = (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step)->setProposal(proposal: $proposal)->setParticipant(participant: $source);
        $this->em->persist($source);
        $this->em->persist($vote);
        $this->em->flush();
        $voteId = $vote->getId();
        $sourceId = $source->getId();
        $targetId = $target->getId();
        $this->participationCookies(participant: $source);
        $targetEmail = $target->getEmail();
        $this->em->clear();

        $this->login(email: $targetEmail);
        $this->em->clear();
        $persisted = $this->em->find(className: ProposalSelectionVote::class, id: $voteId);
        self::assertInstanceOf(ProposalSelectionVote::class, $persisted);
        $transferred = !$closed && $matching;
        self::assertSame($transferred ? $targetId : null, $persisted->getUser()?->getId());
        self::assertSame($transferred ? null : $sourceId, $persisted->getParticipant()?->getId());
        self::assertSame($title, $persisted->getProposal()->getTitle());
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function stepGates(): iterable
    {
        yield 'closed' => [true, true];

        yield 'conflicting email' => [false, false];

        yield 'matching email' => [false, true];
    }
}
