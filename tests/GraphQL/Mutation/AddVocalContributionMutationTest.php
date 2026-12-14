<?php

namespace Capco\Tests\GraphQL\Mutation;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\GraphQL\Mutation\AddVocalContributionMutation;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class AddVocalContributionMutationTest extends TestCase
{
    public function testAttachesVocalToAuthenticatedUser(): void
    {
        $vocal = $this->vocal();
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->expects(self::once())->method('find')->with('vocal-id')->willReturn($vocal);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager);
        $user = new User();

        $result = $mutation(input: new Argument(rawArguments: ['input' => ['vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id')]]), viewer: $user);

        self::assertSame(GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id'), $result['contributionId']);
        self::assertFalse($result['shouldTriggerParticipationWorkflow']);
        self::assertTrue($result['shouldTriggerConsentInternalCommunication']);
        self::assertSame('COMPLETED', $result['completionStatus']);
        self::assertSame($user, $vocal->getUser());
        self::assertNull($vocal->getParticipant());
    }

    public function testAttachesVocalToAnonymousParticipant(): void
    {
        $vocal = $this->vocal();
        $participant = (new Participant())->setToken(token: 'token');
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->willReturn($vocal);
        $helper = $this->createMock(ParticipantHelper::class);
        $helper->expects(self::once())->method('getParticipantByToken')->with('token')->willReturn($participant);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $requirementsResolver = $this->createStub(ParticipantIsMeetingRequirementsResolver::class);
        $requirementsResolver->method('__invoke')->willReturn(false);
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager, participantHelper: $helper, participantIsMeetingRequirementsResolver: $requirementsResolver);

        $result = $mutation(input: new Argument(rawArguments: ['input' => [
            'vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id'),
            'participantToken' => 'token',
        ]]));

        self::assertSame($participant, $vocal->getParticipant());
        self::assertTrue($result['shouldTriggerParticipationWorkflow']);
        self::assertSame('MISSING_REQUIREMENTS', $result['completionStatus']);
        self::assertTrue($result['shouldTriggerConsentInternalCommunication']);
        self::assertSame('token', $result['participantToken']);
        self::assertNull($participant->getLastContributedAt());
    }

    public function testRejectsAlreadySubmittedVocal(): void
    {
        $vocal = $this->vocal()->setCompletedStatus();
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->willReturn($vocal);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager);

        $this->expectException(UserError::class);
        $mutation(input: new Argument(rawArguments: ['input' => ['vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id')]]), viewer: new User());
    }

    public function testRejectsAnonymousAccessWithoutParticipantToken(): void
    {
        $participant = new Participant();
        $vocal = $this->vocal()->setParticipant(participant: $participant);
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->willReturn($vocal);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager);

        $this->expectException(UserError::class);
        $mutation(input: new Argument(rawArguments: ['input' => ['vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id')]]));
    }

    public function testReturnsParticipantTokenForNewAnonymousParticipant(): void
    {
        $vocal = $this->vocal();
        $participant = (new Participant())->setToken(token: 'participant-token');
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->willReturn($vocal);
        $helper = $this->createMock(ParticipantHelper::class);
        $helper->expects(self::once())->method('getOrCreateParticipant')->willReturn($participant);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager, participantHelper: $helper);

        $result = $mutation(input: new Argument(rawArguments: ['input' => ['vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id')]]));

        self::assertSame('participant-token', $result['participantToken']);
        self::assertNotNull($participant->getLastContributedAt());
    }

    public function testTransfersAnonymousVocalToAuthenticatedUserWithParticipantToken(): void
    {
        $participant = (new Participant())->setToken(token: 'participant-token');
        $vocal = $this->vocal()->setParticipant(participant: $participant);
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->willReturn($vocal);
        $helper = $this->createMock(ParticipantHelper::class);
        $helper->expects(self::once())->method('getParticipantByToken')->with('participant-token')->willReturn($participant);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $mutation = $this->mutation(repository: $repository, entityManager: $entityManager, participantHelper: $helper);
        $user = new User();

        $mutation(input: new Argument(rawArguments: ['input' => [
            'vocalId' => GlobalId::toGlobalId(type: 'VocalContribution', id: 'vocal-id'),
            'participantToken' => 'participant-token',
        ]]), viewer: $user);

        self::assertSame($user, $vocal->getUser());
        self::assertNull($vocal->getParticipant());
    }

    private function mutation(
        VocalContributionRepository $repository,
        EntityManagerInterface $entityManager,
        ?ParticipantHelper $participantHelper = null,
        ?ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver = null
    ): AddVocalContributionMutation {
        $stepRepository = $this->createStub(CollectStepRepository::class);
        $stepRepository->method('findVocalContributionStep')->willReturn($this->step());
        $participantIsMeetingRequirementsResolver ??= $this->createStub(ParticipantIsMeetingRequirementsResolver::class);
        $participantIsMeetingRequirementsResolver->method('__invoke')->willReturn(true);
        $viewerIsMeetingRequirementsResolver = $this->createStub(ViewerIsMeetingRequirementsResolver::class);
        $viewerIsMeetingRequirementsResolver->method('__invoke')->willReturn(true);

        return new AddVocalContributionMutation(
            vocalContributionRepository: $repository,
            participantHelper: $participantHelper ?? $this->createStub(ParticipantHelper::class),
            entityManager: $entityManager,
            collectStepRepository: $stepRepository,
            participantIsMeetingRequirementsResolver: $participantIsMeetingRequirementsResolver,
            viewerIsMeetingRequirementsResolver: $viewerIsMeetingRequirementsResolver
        );
    }

    private function step(): CollectStep
    {
        $step = new CollectStep();
        $step->setId(id: 'step-id');

        return $step;
    }

    private function vocal(): VocalContribution
    {
        return (new VocalContribution())
            ->setId(id: 'vocal-id')
            ->setMedia(media: (new Media())->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT))
        ;
    }
}
