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
        $participant = $this->em->find(className: Participant::class, id: 'participant1');
        self::assertInstanceOf(Participant::class, $participant);
        $activity = new \DateTime(datetime: '2024-01-01');
        $participant->setLastContributedAt(lastContributedAt: $activity);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '2025-01-01'));
        $participant->setConfirmationToken(confirmationToken: 'previous-token');
        $participant->setNewEmailConfirmationToken(newEmailConfirmationToken: 'previous-token');
        $participant->setNewEmailToConfirm(newEmailToConfirm: 'pending@example.com');
        $this->em->flush();

        $this->login(email: 'mediator@cap-collectif.com', password: 'toto');
        $response = $this->updateAddress(participantId: 'participant1');
        self::assertArrayNotHasKey('errors', $response, json_encode(value: $response, flags: \JSON_THROW_ON_ERROR));
        self::assertNotNull($response['data']['updateMediatorVotes']['mediator']);

        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: 'participant1');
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
        $participant = (new Participant())->setToken(token: 'unassigned-mediation')->setEmail(email: 'original@example.com');
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();

        $this->login(email: 'mediator@cap-collectif.com', password: 'toto');
        $response = $this->updateAddress(participantId: $id);
        self::assertSame('This participant is not assigned to this mediator.', $response['errors'][0]['message']);

        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertSame('original@example.com', $participant->getEmail());
    }

    public function testCountedMediatedVotesRestartTheReminderCycle(): void
    {
        $step = $this->em->find(className: SelectionStep::class, id: 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $step->setVotesMin(votesMin: 2);
        $step->getRequirements()->clear();
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
        $this->em->flush();
        $this->login(email: 'mediator@cap-collectif.com', password: 'toto');

        $firstProposal = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal1');
        $secondProposal = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal2');
        $input = [
            'mediatorId' => GlobalId::toGlobalId(type: 'Mediator', id: 'mediator1'),
            'participantInfos' => ['email' => 'mediated-vote-reminder@example.test'],
        ];
        $created = $this->graphql(
            query: 'mutation($input: AddMediatorVotesInput!) { addMediatorVotes(input: $input) { participant { id } } }',
            variables: ['input' => $input + [
                'stepId' => GlobalId::toGlobalId(type: 'SelectionStep', id: $step->getId()),
                'proposals' => [$firstProposal],
            ]]
        );
        $globalParticipantId = $created['addMediatorVotes']['participant']['id'];
        $participantId = GlobalId::fromGlobalId(globalId: $globalParticipantId)['id'];
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNull($participant->getLastContributedAt());
        $activity = new \DateTime(datetime: '2024-01-01');
        $participant->setLastContributedAt(lastContributedAt: $activity);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '2025-01-01'));
        $participant->setConfirmationToken(confirmationToken: 'pending-email-change');
        $this->em->flush();

        $this->graphql(
            query: 'mutation($input: UpdateMediatorVotesInput!) { updateMediatorVotes(input: $input) { participant { id } } }',
            variables: ['input' => [
                'participantInfos' => ['email' => 'corrected-mediated-vote@example.test'],
                'participantId' => $globalParticipantId,
                'proposals' => [$firstProposal, $secondProposal],
            ] + $input]
        );

        self::assertSame(2, (int) $this->em->getConnection()->fetchOne(
            query: 'SELECT COUNT(*) FROM votes WHERE participant_id = ? AND is_accounted = 1 AND published = 1',
            params: [$participantId]
        ));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNotNull($participant->getLastContributedAt());
        self::assertGreaterThan($activity, $participant->getLastContributedAt());
        self::assertNull($participant->getAnonymizationReminderEmailSentAt());
    }

    /** @return array<string, mixed> */
    private function updateAddress(string $participantId): array
    {
        return $this->graphResponse(
            query: 'mutation($input:UpdateMediatorVotesInput!){updateMediatorVotes(input:$input){mediator{id}}}',
            variables: ['input' => [
                'participantId' => GlobalId::toGlobalId(type: 'Participant', id: $participantId),
                'mediatorId' => GlobalId::toGlobalId(type: 'Mediator', id: 'mediator1'),
                'participantInfos' => ['email' => 'corrected@example.com'],
                'proposals' => [],
            ]]
        );
    }
}
