<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\Tests\UserBundle\Functional\AccountWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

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
 * @phpunit-reason Exercises anonymous voting through GraphQL and checks persisted accounting and activity.
 */
final class ParticipantVoteReminderTest extends AccountWebTestCase
{
    /** @dataProvider confirmationTimings */
    public function testCountedVotesRestartTheReminderCycleAndWithdrawalPreservesActivity(bool $confirmBeforeLastVote): void
    {
        $step = $this->em->find(className: SelectionStep::class, id: 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setVotesMin(votesMin: 2);
        $step->getRequirements()->clear();
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));

        $activity = new \DateTime(datetime: '2024-01-01');
        $reminder = new \DateTime(datetime: '2025-02-01');
        $participant = (new Participant())
            ->setToken(token: 'minimum-votes-reminder')
            ->setEmail(email: 'vote-reminder@example.test')
            ->setConfirmationToken(confirmationToken: 'pending-email-verification')
            ->setLastContributedAt(lastContributedAt: $activity)
            ->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $reminder)
        ;
        $this->em->persist($participant);
        $this->em->flush();
        $participantId = $participant->getId();
        $voteInput = [
            'stepId' => GlobalId::toGlobalId(type: 'SelectionStep', id: $step->getId()),
            'token' => $participant->getToken(),
        ];
        $query = 'mutation($input: AddProposalSmsVoteInput!) { addProposalSmsVote(input: $input) { errorCode vote { id } } }';
        $result = $this->graphql(query: $query, variables: ['input' => $voteInput + ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: 'proposal1')]]);
        self::assertNull($result['addProposalSmsVote']['errorCode']);
        $connection = $this->em->getConnection();
        $counted = 'SELECT COUNT(*) FROM votes WHERE participant_id = ? AND published = 1 AND is_accounted = 1';
        self::assertSame(0, (int) $connection->fetchOne(query: $counted, params: [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertEquals($activity, $participant->getLastContributedAt());
        self::assertEquals($reminder, $participant->getAnonymizationReminderEmailSentAt());

        if ($confirmBeforeLastVote) {
            $connection->update(table: 'participant', data: ['confirmation_token' => null], criteria: ['id' => $participantId]);
            $this->em->clear();
        }
        $lastVoteInput = $voteInput + ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: 'proposal2')];
        $result = $this->graphql(query: $query, variables: ['input' => $lastVoteInput]);
        self::assertNull($result['addProposalSmsVote']['errorCode']);
        if (!$confirmBeforeLastVote) {
            self::assertSame(0, (int) $connection->fetchOne(query: $counted, params: [$participantId]));
            $connection->update(table: 'participant', data: ['confirmation_token' => null], criteria: ['id' => $participantId]);
            $this->em->clear();
            $this->graphql(
                query: 'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }',
                variables: ['input' => ['contributionId' => $result['addProposalSmsVote']['vote']['id'], 'token' => $voteInput['token']]]
            );
        }

        self::assertSame(2, (int) $connection->fetchOne(query: $counted, params: [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        $renewedAt = $participant->getLastContributedAt();
        self::assertNotNull($renewedAt);
        self::assertGreaterThan($activity, $renewedAt);
        self::assertNull($participant->getAnonymizationReminderEmailSentAt());

        $removed = $this->graphql(
            query: 'mutation($input: RemoveProposalSmsVoteInput!) { removeProposalSmsVote(input: $input) { errorCode } }',
            variables: ['input' => $lastVoteInput]
        );
        self::assertNull($removed['removeProposalSmsVote']['errorCode']);
        self::assertSame(0, (int) $connection->fetchOne(query: $counted, params: [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertEquals($renewedAt, $participant->getLastContributedAt());
    }

    /** @return iterable<string, array{bool}> */
    public static function confirmationTimings(): iterable
    {
        yield 'confirmed before the second vote' => [true];

        yield 'confirmed after the second vote' => [false];
    }
}
