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
        self::getContainer()->set('test.messenger.transport.async', $this->transport);
    }

    /** @dataProvider votingSteps */
    public function testPersistsAnAnonymousVoteAndQueuesItsConfirmation(bool $selection): void
    {
        [$proposal, $step] = $this->openVotingStep($selection);
        $participant = $this->participant();
        $proposalId = $proposal->getId();
        $stepId = $step->getId();
        $participantId = $participant->getId();
        $token = $participant->getToken();

        $data = $this->graphql(self::MUTATION, ['input' => $this->voteInput($proposal, $step, $participant)]);
        $payload = $data['addProposalSmsVote'];

        self::assertNull($payload['errorCode']);
        self::assertSame(ContributionCompletionStatus::COMPLETED, $payload['vote']['completionStatus']);
        self::assertTrue($payload['vote']['isAccounted']);
        self::assertSame($payload['vote']['id'], $payload['voteEdge']['node']['id']);
        self::assertSame($token, $payload['participantToken']);
        self::assertTrue($payload['shouldTriggerConsentInternalCommunication']);
        self::assertCount(1, $this->ballot($participantId));

        $this->em->clear();
        $vote = $this->em->find(AbstractVote::class, $payload['vote']['id']);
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
        [$proposal, $step] = $this->openVotingStep($selection);
        $participant = $this->participant();
        $proposal->unpublish();
        $this->em->flush();

        $response = $this->graphResponse(self::MUTATION, ['input' => $this->voteInput($proposal, $step, $participant)]);

        self::assertSame('Unknown proposal with id: ' . GlobalId::toGlobalId('Proposal', $proposal->getId()), $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot($participant->getId()));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider invalidTargets */
    public function testRejectsAnInvalidTargetWithoutCreatingAVote(string $field, string $type, string $id, string $error): void
    {
        [$proposal, $step] = $this->openVotingStep(false);
        $participant = $this->participant();
        if (QuestionnaireStep::class === $type) {
            $questionnaireStep = $this->em->find(QuestionnaireStep::class, $id);
            self::assertInstanceOf(QuestionnaireStep::class, $questionnaireStep);
            $questionnaireStep->setIsEnabled(true);
            $questionnaireStep->getProject()->setVisibility(ProjectVisibilityMode::VISIBILITY_PUBLIC);
            $this->em->flush();
        }
        $input = $this->voteInput($proposal, $step, $participant);
        $input[$field] = GlobalId::toGlobalId('proposalId' === $field ? 'Proposal' : 'AbstractStep', $id);

        $response = $this->graphResponse(self::MUTATION, ['input' => $input]);

        self::assertSame($error . $input[$field], $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot($participant->getId()));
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
        [$proposal, $step] = $this->openVotingStep($selection);
        $participant = $this->participant();
        if ($closed) {
            $step->setEndAt(new \DateTime('2001-01-01'));
        } else {
            $step->setVoteType(VoteType::DISABLED);
        }
        $this->em->flush();

        $response = $this->graphResponse(self::MUTATION, ['input' => $this->voteInput($proposal, $step, $participant)]);

        self::assertSame($error, $response['errors'][0]['message']);
        self::assertNull($response['data']['addProposalSmsVote']);
        self::assertSame([], $this->ballot($participant->getId()));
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
        [$proposal, $step] = $this->openVotingStep($selection);
        $step->setVotesLimit(1);
        $participant = $this->participant();
        $previousProposal = $this->em->find(Proposal::class, 'proposal1');
        self::assertInstanceOf(Proposal::class, $previousProposal);
        $vote = $step instanceof SelectionStep
            ? (new ProposalSelectionVote())->setSelectionStep($step)
            : (new ProposalCollectVote())->setCollectStep($step);
        $vote->setProposal($previousProposal)->setParticipant($participant)->setPrivate(true);
        $this->em->persist($vote);
        $this->em->flush();
        $previousBallot = $this->ballot($participant->getId());
        self::assertCount(1, $previousBallot);

        $data = $this->graphql(self::MUTATION, ['input' => $this->voteInput($proposal, $step, $participant)]);
        $payload = $data['addProposalSmsVote'];

        self::assertSame('VOTE_LIMIT_REACHED', $payload['errorCode']);
        self::assertNull($payload['vote']);
        self::assertSame(1, $payload['votes']['totalCount']);
        self::assertFalse($payload['shouldTriggerConsentInternalCommunication']);
        self::assertSame($previousBallot, $this->ballot($participant->getId()));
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
        $proposal = $this->em->find(Proposal::class, 'proposal2');
        self::assertInstanceOf(Proposal::class, $proposal);
        $step = $selection ? $this->em->find(SelectionStep::class, 'selectionstep1') : $proposal->getStep();
        self::assertTrue($step instanceof CollectStep || $step instanceof SelectionStep);
        $step->setIsEnabled(true);
        $step->setStartAt(new \DateTime('2000-01-01'));
        $step->setEndAt(new \DateTime('2099-12-31'));
        $step->setVoteType(VoteType::SIMPLE);
        $step->setVotesMin(null);
        $step->setVotesLimit(null);
        $step->setVotesRanking(false);
        $step->setBudget(null);
        $step->setVoteThreshold(null);
        $step->setSecretBallot(false);
        $step->setSendVoteConfirmationEmail(true);
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $this->em->flush();

        return [$proposal, $step];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())
            ->setEmail($this->uniqueEmail())
            ->setUsername('Anonymous voter')
            ->setToken(bin2hex(random_bytes(32)))
            ->setConfirmationToken(null)
            ->setConsentInternalCommunication(false)
        ;
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    /** @return array{proposalId: string, stepId: string, token: string, anonymously: bool} */
    private function voteInput(Proposal $proposal, CollectStep|SelectionStep $step, Participant $participant): array
    {
        return [
            'proposalId' => GlobalId::toGlobalId('Proposal', $proposal->getId()),
            'stepId' => GlobalId::toGlobalId('AbstractStep', $step->getId()),
            'token' => base64_encode($participant->getToken()),
            'anonymously' => true,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function ballot(string $participantId): array
    {
        return $this->em->getConnection()->fetchAllAssociative(
            'SELECT id, proposal_id, collect_step_id, selection_step_id, completion_status, is_accounted, private FROM votes WHERE participant_id = ? ORDER BY id',
            [$participantId],
        );
    }
}
