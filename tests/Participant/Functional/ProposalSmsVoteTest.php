<?php

declare(strict_types=1);

namespace Capco\Tests\Participant\Functional;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\VoteType;
use Capco\AppBundle\Message\ProposalVoteConfirmationMessage;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Messenger\Transport\InMemoryTransport;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises anonymous voting through HTTP with real SQL persistence and transactional cleanup.
 * Search and message delivery are replaced at their boundaries; no external delivery is asserted.
 */
final class ProposalSmsVoteTest extends ParticipantWebTestCase
{
    private const MUTATION = <<<'GRAPHQL'
        mutation ($input: AddProposalSmsVoteInput!) {
            addProposalSmsVote(input: $input) {
                errorCode
                vote { id completionStatus isAccounted }
                voteEdge { node { id } }
                votes { totalCount }
                participantToken
                shouldTriggerConsentInternalCommunication
            }
        }
        GRAPHQL;

    private InMemoryTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $this->transport);
    }

    /** @dataProvider votingSteps */
    public function testPersistsAnAnonymousVoteAndQueuesItsConfirmation(bool $selection): void
    {
        [$proposal, $step] = $this->openVotingStep(selection: $selection);
        $participant = $this->participant();
        $proposalId = $proposal->getId();
        $stepId = $step->getId();
        $participantId = $participant->getId();
        $token = $participant->getToken();

        $data = $this->graphql(query: self::MUTATION, variables: ['input' => $this->voteInput(proposal: $proposal, step: $step, participant: $participant)]);
        $payload = $data['addProposalSmsVote'];

        self::assertNull($payload['errorCode']);
        self::assertSame(ContributionCompletionStatus::COMPLETED, $payload['vote']['completionStatus']);
        self::assertTrue($payload['vote']['isAccounted']);
        self::assertSame($payload['vote']['id'], $payload['voteEdge']['node']['id']);
        self::assertSame($token, $payload['participantToken']);
        self::assertTrue($payload['shouldTriggerConsentInternalCommunication']);
        self::assertCount(1, $this->ballot(participantId: $participantId));

        $this->em->clear();
        $vote = $this->em->find(className: AbstractVote::class, id: $payload['vote']['id']);
        self::assertInstanceOf($selection ? ProposalSelectionVote::class : ProposalCollectVote::class, $vote);
        self::assertSame($proposalId, $vote->getProposal()->getId());
        self::assertSame($stepId, $vote->getStep()->getId());
        self::assertSame($participantId, $vote->getParticipant()->getId());
        self::assertNull($vote->getUser());
        self::assertTrue($vote->isPrivate());
        self::assertTrue($vote->getIsAccounted());
        self::assertSame(ContributionCompletionStatus::COMPLETED, $vote->getCompletionStatus());
        self::assertNotNull($vote->getParticipant()->getLastContributedAt());

        $messages = $this->transport->getSent();
        self::assertCount(1, $messages);
        $message = $messages[0]->getMessage();
        self::assertInstanceOf(ProposalVoteConfirmationMessage::class, $message);
        self::assertSame((int) $vote->getId(), $message->voteId);
    }

    /** @dataProvider votingSteps */
    public function testRejectsAnUnpublishedProposalWithoutCreatingAVote(bool $selection): void
    {
        [$proposal, $step] = $this->openVotingStep(selection: $selection);
        $participant = $this->participant();
        $proposal->unpublish();
        $this->em->flush();

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $this->voteInput(proposal: $proposal, step: $step, participant: $participant)]);

        self::assertSame('Unknown proposal with id: ' . GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot(participantId: $participant->getId()));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider invalidTargets */
    public function testRejectsAnInvalidTargetWithoutCreatingAVote(string $field, string $type, string $id, string $error): void
    {
        [$proposal, $step] = $this->openVotingStep(selection: false);
        $participant = $this->participant();
        if (QuestionnaireStep::class === $type) {
            $questionnaireStep = $this->em->find(className: QuestionnaireStep::class, id: $id);
            self::assertInstanceOf(QuestionnaireStep::class, $questionnaireStep);
            $questionnaireStep->setIsEnabled(isEnabled: true);
            $questionnaireStep->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
            $this->em->flush();
        }
        $input = $this->voteInput(proposal: $proposal, step: $step, participant: $participant);
        $input[$field] = GlobalId::toGlobalId(type: 'proposalId' === $field ? 'Proposal' : 'AbstractStep', id: $id);

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $input]);

        self::assertSame($error . $input[$field], $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot(participantId: $participant->getId()));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function invalidTargets(): iterable
    {
        yield 'missing proposal' => ['proposalId', Proposal::class, 'missing-vote-proposal', 'Unknown proposal with id: '];

        yield 'missing step' => ['stepId', CollectStep::class, 'missing-vote-step', 'Unknown step with id: '];

        yield 'questionnaire step' => ['stepId', QuestionnaireStep::class, 'questionnairestep1', 'Wrong step with id: '];
    }

    /** @dataProvider unavailableVotingSteps */
    public function testRejectsAnUnavailableStepWithoutCreatingAVote(bool $selection, bool $closed, string $error): void
    {
        [$proposal, $step] = $this->openVotingStep(selection: $selection);
        $participant = $this->participant();
        if ($closed) {
            $step->setEndAt(endAt: new \DateTime(datetime: '2001-01-01'));
        } else {
            $step->setVoteType(voteType: VoteType::DISABLED);
        }
        $this->em->flush();

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $this->voteInput(proposal: $proposal, step: $step, participant: $participant)]);

        self::assertSame($error, $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot(participantId: $participant->getId()));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @return iterable<string, array{bool, bool, string}> */
    public static function unavailableVotingSteps(): iterable
    {
        yield 'closed collect step' => [false, true, 'This step is no longer contributable.'];

        yield 'closed selection step' => [true, true, 'This step is no longer contributable.'];

        yield 'collect step with voting disabled' => [false, false, 'This step is not votable.'];

        yield 'selection step with voting disabled' => [true, false, 'This step is not votable.'];
    }

    /** @dataProvider votingSteps */
    public function testRejectsAVoteAtTheLimitAndPreservesTheExistingBallot(bool $selection): void
    {
        [$proposal, $step] = $this->openVotingStep(selection: $selection);
        $step->setVotesLimit(limit: 1);
        $participant = $this->participant();
        $previousProposal = $this->em->find(className: Proposal::class, id: 'proposal1');
        self::assertInstanceOf(Proposal::class, $previousProposal);
        $vote = $step instanceof SelectionStep
            ? (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step)
            : (new ProposalCollectVote())->setCollectStep(collectStep: $step);
        $vote->setProposal(proposal: $previousProposal)->setParticipant(participant: $participant)->setPrivate(true);
        $this->em->persist($vote);
        $this->em->flush();
        $previousBallot = $this->ballot(participantId: $participant->getId());
        self::assertCount(1, $previousBallot);

        $data = $this->graphql(query: self::MUTATION, variables: ['input' => $this->voteInput(proposal: $proposal, step: $step, participant: $participant)]);
        $payload = $data['addProposalSmsVote'];

        self::assertSame('VOTE_LIMIT_REACHED', $payload['errorCode']);
        self::assertNull($payload['vote']);
        self::assertSame(1, $payload['votes']['totalCount']);
        self::assertFalse($payload['shouldTriggerConsentInternalCommunication']);
        self::assertSame($previousBallot, $this->ballot(participantId: $participant->getId()));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @return iterable<string, array{bool}> */
    public static function votingSteps(): iterable
    {
        yield 'collect step' => [false];

        yield 'selection step' => [true];
    }

    /** @return array{Proposal, CollectStep|SelectionStep} */
    private function openVotingStep(bool $selection): array
    {
        // This fixture proposal belongs to both its collect step and selectionstep1.
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal2');
        self::assertInstanceOf(Proposal::class, $proposal);
        $step = $selection ? $this->em->find(className: SelectionStep::class, id: 'selectionstep1') : $proposal->getStep();
        self::assertTrue($step instanceof CollectStep || $step instanceof SelectionStep);
        $step->setIsEnabled(isEnabled: true);
        $step->setStartAt(startAt: new \DateTime(datetime: '2000-01-01'));
        $step->setEndAt(endAt: new \DateTime(datetime: '2099-12-31'));
        $step->setVoteType(voteType: VoteType::SIMPLE);
        $step->setVotesMin(votesMin: null);
        $step->setVotesLimit(limit: null);
        $step->setVotesRanking(value: false);
        $step->setBudget(budget: null);
        $step->setVoteThreshold(voteThreshold: null);
        $step->setSecretBallot(secretBallot: false);
        $step->setSendVoteConfirmationEmail(sendVoteConfirmationEmail: true);
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $this->em->flush();

        return [$proposal, $step];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())
            ->setEmail(email: $this->uniqueEmail())
            ->setUsername(username: 'Anonymous voter')
            ->setToken(token: bin2hex(string: random_bytes(length: 32)))
            ->setConfirmationToken(confirmationToken: null)
            ->setConsentInternalCommunication(consentInternalCommunication: false)
        ;
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    /** @return array{proposalId: string, stepId: string, token: string, anonymously: bool} */
    private function voteInput(Proposal $proposal, CollectStep|SelectionStep $step, Participant $participant): array
    {
        return [
            'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId()),
            'token' => base64_encode(string: $participant->getToken()),
            'anonymously' => true,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function ballot(string $participantId): array
    {
        return $this->em->getConnection()->fetchAllAssociative(
            query: 'SELECT id, proposal_id, collect_step_id, selection_step_id, completion_status, is_accounted, private FROM votes WHERE participant_id = ? ORDER BY id',
            params: [$participantId],
        );
    }
}
