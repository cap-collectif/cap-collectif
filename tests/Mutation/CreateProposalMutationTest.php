<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Mutation\CreateProposalMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Invokes GraphQL mutations directly with mocked dependencies instead of verifying the HTTP
 * contract and persisted effects.
 */
class CreateProposalMutationTest extends TestCase
{
    public function testCreateProposalDoesNotIncreasePublicParticipantCountBeforeDeferredPriorModerationStarts(): void
    {
        $proposalFormId = 'proposalForm1';
        $step = $this->createMock(CollectStep::class);
        $step->method('getId')->willReturn('collectStep1');
        $step->method('isProposalModerationEnabled')->willReturn(true);
        $project = $this->createMock(Project::class);
        $step->method('getProject')->willReturn($project);

        $proposalForm = $this->createMock(ProposalForm::class);
        $proposalForm->method('getStep')->willReturn($step);

        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getId')->willReturn('proposal1');
        $proposal->method('requiresPriorModeration')->willReturn(true);
        $proposal->method('isAwaitingEmailConfirmationForPriorModeration')->willReturn(true);

        $participant = $this->createMock(Participant::class);
        $participant->method('isConsentInternalCommunication')->willReturn(true);
        $participant->method('getUsername')->willReturn('Participant');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('transactional')->willReturnCallback(static fn (callable $callback) => $callback());
        $em->expects($this->once())->method('refresh')->with($step, LockMode::PESSIMISTIC_WRITE);
        $em->expects($this->once())->method('flush');

        $proposalRepository = $this->createMock(ProposalRepository::class);
        $proposalRepository
            ->method('findCreatedSinceIntervalByAuthor')
            ->with($participant, 'PT1M', 'participant')
            ->willReturn([])
        ;
        $proposalRepository
            ->method('getProposalCountByStepAndContributor')
            ->with($step, $participant)
            ->willReturn(1)
        ;

        $participantHelper = $this->createMock(ParticipantHelper::class);
        $participantHelper->method('getOrCreateParticipant')->with('participant-token')->willReturn($participant);

        $participantRequirements = $this->createMock(ParticipantIsMeetingRequirementsResolver::class);
        $participantRequirements->method('__invoke')->willReturn(true);

        $participantRepository = $this->createMock(ParticipantRepository::class);
        $participantRepository
            ->method('findWithContributionsByProjectAndParticipant')
            ->with($project, $participant)
            ->willReturn(false)
        ;

        $participantsTotalCount = $this->createMock(ProjectParticipantsTotalCountCacheHandler::class);
        $participantsTotalCount->expects($this->never())->method('incrementTotalCount');

        $mutation = new class(logger: $this->createMock(LoggerInterface::class), globalIdResolver: $this->createMock(GlobalIdResolver::class), em: $em, formFactory: $this->createMock(FormFactoryInterface::class), proposalFormRepository: $this->createMock(ProposalFormRepository::class), redisStorageHelper: $this->createMock(RedisStorageHelper::class), proposalFormProposalsDataLoader: $this->createMock(ProposalFormProposalsDataLoader::class), indexer: $this->createMock(Indexer::class), toggleManager: $this->createMock(Manager::class), responsesFormatter: $this->createMock(ResponsesFormatter::class), proposalRepository: $proposalRepository, publisher: $this->createMock(Publisher::class), participantIsMeetingRequirementsResolver: $participantRequirements, viewerIsMeetingRequirementsResolver: $this->createMock(ViewerIsMeetingRequirementsResolver::class), participantHelper: $participantHelper, participantRepository: $participantRepository, participantsTotalCountCacheHandler: $participantsTotalCount, tokenGenerator: $this->createMock(TokenGeneratorInterface::class)) extends CreateProposalMutation {
            public ProposalForm $proposalForm;
            public Proposal $proposal;

            /** @param array<string, mixed> $values */
            protected function getProposalForm(
                array $values,
                ?ContributorInterface $contributor = null
            ): ProposalForm {
                return $this->proposalForm;
            }

            /** @param array<string, mixed> $values */
            protected function createAndIndexProposal(
                array $values,
                ProposalForm $proposalForm,
                bool $draft,
                string $formType,
                ContributorInterface $contributor
            ): Proposal {
                return $this->proposal;
            }
        };
        $mutation->proposalForm = $proposalForm;
        $mutation->proposal = $proposal;

        $mutation(input: new Argument(rawArguments: ['input' => [
            'proposalFormId' => $proposalFormId,
            'participantToken' => 'participant-token',
            'title' => 'A moderated proposal',
        ]]));
    }

    public function testCreateProposalPublishesCreationMessage(): void
    {
        $proposalId = 'proposal1';
        $proposalFormId = 'proposalForm1';
        $step = $this->createMock(CollectStep::class);
        $step->method('getId')->willReturn('collectStep1');
        $step->method('getProject')->willReturn(null);

        $proposalForm = $this->createMock(ProposalForm::class);
        $proposalForm->method('getStep')->willReturn($step);

        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getId')->willReturn($proposalId);

        $viewer = $this->createMock(User::class);
        $viewer->method('isConsentInternalCommunication')->willReturn(true);
        $viewer->method('getUsername')->willReturn('viewer');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('transactional')->willReturnCallback(static fn (callable $callback) => $callback());
        $em->expects($this->once())->method('refresh')->with($step, LockMode::PESSIMISTIC_WRITE);
        $em->expects($this->once())->method('flush');

        $proposalRepository = $this->createMock(ProposalRepository::class);
        $proposalRepository
            ->method('findCreatedSinceIntervalByAuthor')
            ->with($viewer, 'PT1M', 'author')
            ->willReturn([])
        ;
        $proposalRepository
            ->method('getProposalCountByStepAndContributor')
            ->with($step, $viewer)
            ->willReturn(2)
        ;

        $publisher = $this->createMock(Publisher::class);
        $publisher
            ->expects($this->once())
            ->method('publish')
            ->with(
                CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                $this->callback(
                    fn (Message $message): bool => $message->getBody() === json_encode(value: ['proposalId' => $proposalId])
                )
            )
        ;

        $viewerIsMeetingRequirementsResolver = $this->createMock(ViewerIsMeetingRequirementsResolver::class);
        $viewerIsMeetingRequirementsResolver->method('__invoke')->willReturn(true);

        $mutation = new class(logger: $this->createMock(LoggerInterface::class), globalIdResolver: $this->createMock(GlobalIdResolver::class), em: $em, formFactory: $this->createMock(FormFactoryInterface::class), proposalFormRepository: $this->createMock(ProposalFormRepository::class), redisStorageHelper: $this->createMock(RedisStorageHelper::class), proposalFormProposalsDataLoader: $this->createMock(ProposalFormProposalsDataLoader::class), indexer: $this->createMock(Indexer::class), toggleManager: $this->createMock(Manager::class), responsesFormatter: $this->createMock(ResponsesFormatter::class), proposalRepository: $proposalRepository, publisher: $publisher, participantIsMeetingRequirementsResolver: $this->createMock(ParticipantIsMeetingRequirementsResolver::class), viewerIsMeetingRequirementsResolver: $viewerIsMeetingRequirementsResolver, participantHelper: $this->createMock(ParticipantHelper::class), participantRepository: $this->createMock(ParticipantRepository::class), participantsTotalCountCacheHandler: $this->createMock(ProjectParticipantsTotalCountCacheHandler::class), tokenGenerator: $this->createMock(TokenGeneratorInterface::class)) extends CreateProposalMutation {
            public ProposalForm $proposalForm;
            public Proposal $proposal;

            /** @param array<string, mixed> $values */
            protected function getProposalForm(
                array $values,
                ?ContributorInterface $contributor = null
            ): ProposalForm {
                return $this->proposalForm;
            }

            /** @param array<string, mixed> $values */
            protected function createAndIndexProposal(
                array $values,
                ProposalForm $proposalForm,
                bool $draft,
                string $formType,
                ContributorInterface $contributor
            ): Proposal {
                return $this->proposal;
            }
        };
        $mutation->proposalForm = $proposalForm;
        $mutation->proposal = $proposal;

        $payload = $mutation(input: new Argument(rawArguments: ['input' => [
            'proposalFormId' => $proposalFormId,
            'title' => 'A proposal',
        ]]), user: $viewer);

        self::assertFalse($payload['shouldTriggerWorkflow']);
    }
}
