<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\GraphQL\Mutation\ProposalVoteAccountHandler;
use Capco\AppBundle\GraphQL\Mutation\ValidateContributionMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Capco\AppBundle\Service\ReplyCounterIndexer;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;
use Swarrot\SwarrotBundle\Broker\Publisher;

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
class ValidateModeratedContributionMutationTest extends TestCase
{
    private GlobalIdResolver $globalIdResolver;
    private ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver;
    private ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver;
    private UrlResolver $stepUrlResolver;
    private ParticipantHelper $participantHelper;
    private ReplyCounterIndexer $replyCounterIndexer;

    private ValidateContributionMutation $validateContributionMutation;

    private User $viewer;

    private Participant $participant;

    private Reply $reply;

    private Questionnaire $questionnaire;

    private QuestionnaireStep $questionnaireStep;
    private ProposalVoteAccountHandler $proposalVoteAccountHandler;

    private Indexer $indexer;

    private ProposalSelectionVoteRepository $proposalSelectionVoteRepository;

    private ProposalCollectVoteRepository $proposalCollectVoteRepository;

    private ProjectParticipantsTotalCountCacheHandler $projectParticipantsTotalCountCacheHandler;
    private ParticipantRepository $participantRepository;
    private Publisher $publisher;

    private CollectStepRepository $collectStepRepository;

    private EntityManagerInterface $em;

    private Manager $toggleManager;

    protected function setUp(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $this->em = $em;
        $this->globalIdResolver = $this->createMock(GlobalIdResolver::class);
        $this->participantIsMeetingRequirementsResolver = $this->createMock(ParticipantIsMeetingRequirementsResolver::class);
        $this->viewerIsMeetingRequirementsResolver = $this->createMock(ViewerIsMeetingRequirementsResolver::class);
        $this->stepUrlResolver = $this->createMock(UrlResolver::class);
        $this->participantHelper = $this->createMock(ParticipantHelper::class);
        $this->replyCounterIndexer = $this->createMock(ReplyCounterIndexer::class);
        $this->viewer = $this->createMock(User::class);
        $this->participant = $this->createMock(Participant::class);
        $this->reply = $this->createMock(Reply::class);
        $this->questionnaire = $this->createMock(Questionnaire::class);
        $this->questionnaireStep = $this->createMock(QuestionnaireStep::class);
        $this->proposalVoteAccountHandler = $this->createMock(ProposalVoteAccountHandler::class);
        $this->indexer = $this->createMock(Indexer::class);
        $this->proposalSelectionVoteRepository = $this->createMock(ProposalSelectionVoteRepository::class);
        $this->proposalCollectVoteRepository = $this->createMock(ProposalCollectVoteRepository::class);
        $this->projectParticipantsTotalCountCacheHandler = $this->createMock(ProjectParticipantsTotalCountCacheHandler::class);
        $this->participantRepository = $this->createMock(ParticipantRepository::class);
        $this->publisher = $this->createMock(Publisher::class);
        $this->collectStepRepository = $this->createMock(CollectStepRepository::class);
        $this->toggleManager = $this->createMock(Manager::class);
        $this->validateContributionMutation = new ValidateContributionMutation(
            $em,
            $this->globalIdResolver,
            $this->participantIsMeetingRequirementsResolver,
            $this->viewerIsMeetingRequirementsResolver,
            $this->stepUrlResolver,
            $this->participantHelper,
            $this->replyCounterIndexer,
            $this->proposalVoteAccountHandler,
            $this->indexer,
            $this->proposalSelectionVoteRepository,
            $this->proposalCollectVoteRepository,
            $this->projectParticipantsTotalCountCacheHandler,
            $this->participantRepository,
            $this->publisher,
            $this->collectStepRepository,
            $this->toggleManager,
            $this->createMock(ProposalVoteConfirmation::class)
        );
    }

    public function testValidatingDeferredModeratedProposalDoesNotPublishOrNotifyBeforeEmailConfirmation(): void
    {
        $proposalId = 'deferred-proposal';
        $step = $this->createMock(CollectStep::class);
        $step->method('isOpen')->willReturn(true);
        $step->method('getId')->willReturn('collect-step');
        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getId')->willReturn($proposalId);
        $proposal->method('getStep')->willReturn($step);
        $proposal->method('getParticipant')->willReturn($this->participant);
        $proposal->method('requiresPriorModeration')->willReturn(true);
        $proposal->method('isAwaitingEmailConfirmationForPriorModeration')->willReturn(true);
        $proposal->expects($this->once())->method('setCompletedStatus');
        $proposal->expects($this->never())->method('setPublishedAt');
        $this->participantHelper->expects($this->once())->method('getParticipantByToken')->with('token')->willReturn($this->participant);
        $this->globalIdResolver->expects($this->once())->method('resolve')->with(
            'proposal-id',
            null,
            $this->callback(static fn ($context): bool => $context instanceof \ArrayObject && true === $context->offsetGet(key: 'disable_acl'))
        )->willReturn($proposal);
        $this->participantIsMeetingRequirementsResolver->expects($this->once())->method('__invoke')->willReturn(true);
        $this->stepUrlResolver->expects($this->once())->method('getStepUrl')->with($step, true)->willReturn('/proposal-step');
        $this->em->expects($this->once())->method('flush');
        $this->publisher->expects($this->never())->method('publish');
        $this->indexer->expects($this->never())->method('index');

        $result = $this->validateContributionMutation->__invoke(input: new Argument(rawArguments: ['input' => [
            'token' => 'token',
            'contributionId' => 'proposal-id',
        ]]));

        self::assertSame('/proposal-step', $result['redirectUrl']);
    }
}
