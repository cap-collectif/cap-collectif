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
        $step = $this->em->find(SelectionStep::class, 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setVotesMin(2);
        $step->getRequirements()->clear();
        $step->addRequirement((new Requirement())->setType(Requirement::EMAIL_VERIFIED)->setPosition(0));

        $activity = new \DateTime('2024-01-01');
        $reminder = new \DateTime('2025-02-01');
        $participant = (new Participant())
            ->setToken('minimum-votes-reminder')
            ->setEmail('vote-reminder@example.test')
            ->setConfirmationToken('pending-email-verification')
            ->setLastContributedAt($activity)
            ->setAnonymizationReminderEmailSentAt($reminder)
        ;
        $this->em->persist($participant);
        $this->em->flush();
        $participantId = $participant->getId();
        $voteInput = [
            'stepId' => GlobalId::toGlobalId('SelectionStep', $step->getId()),
            'token' => $participant->getToken(),
        ];
        $query = 'mutation($input: AddProposalSmsVoteInput!) { addProposalSmsVote(input: $input) { errorCode vote { id } } }';
        $result = $this->graphql($query, ['input' => $voteInput + ['proposalId' => GlobalId::toGlobalId('Proposal', 'proposal1')]]);
        self::assertNull($result['addProposalSmsVote']['errorCode']);
        $connection = $this->em->getConnection();
        $counted = 'SELECT COUNT(*) FROM votes WHERE participant_id = ? AND published = 1 AND is_accounted = 1';
        self::assertSame(0, (int) $connection->fetchOne($counted, [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertEquals($activity, $participant->getLastContributedAt());
        self::assertEquals($reminder, $participant->getAnonymizationReminderEmailSentAt());

        if ($confirmBeforeLastVote) {
            $connection->update('participant', ['confirmation_token' => null], ['id' => $participantId]);
            $this->em->clear();
        }
        $lastVoteInput = $voteInput + ['proposalId' => GlobalId::toGlobalId('Proposal', 'proposal2')];
        $result = $this->graphql($query, ['input' => $lastVoteInput]);
        self::assertNull($result['addProposalSmsVote']['errorCode']);
        if (!$confirmBeforeLastVote) {
            self::assertSame(0, (int) $connection->fetchOne($counted, [$participantId]));
            $connection->update('participant', ['confirmation_token' => null], ['id' => $participantId]);
            $this->em->clear();
            $this->graphql(
                'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }',
                ['input' => ['contributionId' => $result['addProposalSmsVote']['vote']['id'], 'token' => $voteInput['token']]]
            );
        }

        self::assertSame(2, (int) $connection->fetchOne($counted, [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        $renewedAt = $participant->getLastContributedAt();
        self::assertNotNull($renewedAt);
        self::assertGreaterThan($activity, $renewedAt);
        self::assertNull($participant->getAnonymizationReminderEmailSentAt());

        $removed = $this->graphql(
            'mutation($input: RemoveProposalSmsVoteInput!) { removeProposalSmsVote(input: $input) { errorCode } }',
            ['input' => $lastVoteInput]
        );
        self::assertNull($removed['removeProposalSmsVote']['errorCode']);
        self::assertSame(0, (int) $connection->fetchOne($counted, [$participantId]));
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $participantId);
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
