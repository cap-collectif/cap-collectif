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
 * @phpunit-reason Exercises authorized mediator edits and persisted reminder state through GraphQL.
 */
final class MediatorParticipantReminderTest extends AccountWebTestCase
{
    public static function featureFlagOverrides(): array
    {
        return ['mediator' => true];
    }

    public function testMediatorConfirmsCorrectedAddressAndRestartsTheReminderAtThatAddress(): void
    {
        $participant = $this->em->find(Participant::class, 'participant1');
        self::assertInstanceOf(Participant::class, $participant);
        $activity = new \DateTime('2024-01-01');
        $participant->setLastContributedAt($activity);
        $participant->setAnonymizationReminderEmailSentAt(new \DateTime('2025-01-01'));
        $participant->setConfirmationToken('previous-token');
        $participant->setNewEmailConfirmationToken('previous-token');
        $participant->setNewEmailToConfirm('pending@example.com');
        $this->em->flush();

        $this->login('mediator@cap-collectif.com', 'toto');
        $response = $this->updateAddress('participant1');
        self::assertArrayNotHasKey('errors', $response, json_encode($response, \JSON_THROW_ON_ERROR));
        self::assertNotNull($response['data']['updateMediatorVotes']['mediator']);

        $this->em->clear();
        $participant = $this->em->find(Participant::class, 'participant1');
        self::assertInstanceOf(Participant::class, $participant);
        self::assertSame('corrected@example.com', $participant->getEmail());
        self::assertTrue($participant->isEmailConfirmed());
        self::assertNull($participant->getNewEmailConfirmationToken());
        self::assertNull($participant->getNewEmailToConfirm());
        self::assertNull($participant->getAnonymizationReminderEmailSentAt());
        self::assertEquals($activity, $participant->getLastContributedAt());
    }

    public function testMediatorCannotConfirmAnAddressOutsideTheirMediation(): void
    {
        $participant = (new Participant())->setToken('unassigned-mediation')->setEmail('original@example.com');
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();

        $this->login('mediator@cap-collectif.com', 'toto');
        $response = $this->updateAddress($id);
        self::assertSame('This participant is not assigned to this mediator.', $response['errors'][0]['message']);

        $this->em->clear();
        $participant = $this->em->find(Participant::class, $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertSame('original@example.com', $participant->getEmail());
    }

    public function testCountedMediatedVotesRestartTheReminderCycle(): void
    {
        $step = $this->em->find(SelectionStep::class, 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setVotesMin(2);
        $step->getRequirements()->clear();
        $step->addRequirement((new Requirement())->setType(Requirement::EMAIL_VERIFIED)->setPosition(0));
        $this->em->flush();
        $this->login('mediator@cap-collectif.com', 'toto');

        $firstProposal = GlobalId::toGlobalId('Proposal', 'proposal1');
        $secondProposal = GlobalId::toGlobalId('Proposal', 'proposal2');
        $input = [
            'mediatorId' => GlobalId::toGlobalId('Mediator', 'mediator1'),
            'participantInfos' => ['email' => 'mediated-vote-reminder@example.test'],
        ];
        $created = $this->graphql(
            'mutation($input: AddMediatorVotesInput!) { addMediatorVotes(input: $input) { participant { id } } }',
            ['input' => $input + [
                'stepId' => GlobalId::toGlobalId('SelectionStep', $step->getId()),
                'proposals' => [$firstProposal],
            ]]
        );
        $globalParticipantId = $created['addMediatorVotes']['participant']['id'];
        $participantId = GlobalId::fromGlobalId($globalParticipantId)['id'];
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNull($participant->getLastContributedAt());
        $activity = new \DateTime('2024-01-01');
        $participant->setLastContributedAt($activity);
        $participant->setAnonymizationReminderEmailSentAt(new \DateTime('2025-01-01'));
        $participant->setConfirmationToken('pending-email-change');
        $this->em->flush();

        $this->graphql(
            'mutation($input: UpdateMediatorVotesInput!) { updateMediatorVotes(input: $input) { participant { id } } }',
            ['input' => [
                'participantInfos' => ['email' => 'corrected-mediated-vote@example.test'],
                'participantId' => $globalParticipantId,
                'proposals' => [$firstProposal, $secondProposal],
            ] + $input]
        );

        self::assertSame(2, (int) $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM votes WHERE participant_id = ? AND is_accounted = 1 AND published = 1',
            [$participantId]
        ));
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNotNull($participant->getLastContributedAt());
        self::assertGreaterThan($activity, $participant->getLastContributedAt());
        self::assertNull($participant->getAnonymizationReminderEmailSentAt());
    }

    /** @return array<string, mixed> */
    private function updateAddress(string $participantId): array
    {
        return $this->graphResponse(
            'mutation($input:UpdateMediatorVotesInput!){updateMediatorVotes(input:$input){mediator{id}}}',
            ['input' => [
                'participantId' => GlobalId::toGlobalId('Participant', $participantId),
                'mediatorId' => GlobalId::toGlobalId('Mediator', 'mediator1'),
                'participantInfos' => ['email' => 'corrected@example.com'],
                'proposals' => [],
            ]]
        );
    }
}
