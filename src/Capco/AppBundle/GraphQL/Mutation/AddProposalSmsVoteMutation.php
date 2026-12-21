<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Exception\ContributorAlreadyUsedPhoneException;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerHasVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Service\ContributionValidator;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Capco\AppBundle\Service\ProposalVotePeriodChecker;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AddProposalSmsVoteMutation implements MutationInterface
{
    use MutationTrait;

    public const PROPOSAL_ALREADY_VOTED = 'PROPOSAL_ALREADY_VOTED';
    public const VOTE_LIMIT_REACHED = 'VOTE_LIMIT_REACHED';
    public const PHONE_ALREADY_USED = 'PHONE_ALREADY_USED';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly ProposalViewerVoteDataLoader $proposalViewerVoteDataLoader,
        private readonly ProposalViewerHasVoteDataLoader $proposalViewerHasVoteDataLoader,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly RequestGuesserInterface $requestGuesser,
        private readonly ParticipantHelper $participantHelper,
        private readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly ContributionValidator $contributionValidator,
        private readonly Indexer $indexer,
        private readonly ParticipantRepository $participantRepository,
        private readonly ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        private readonly ProposalVotePeriodChecker $proposalVotePeriodChecker,
        private readonly ProposalVoteConfirmation $proposalVoteConfirmation,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $proposalId = $input->offsetGet(offset: 'proposalId');
        $stepId = $input->offsetGet(offset: 'stepId');

        $token = $input->offsetGet(offset: 'token');

        $participant = $this->participantHelper->getOrCreateParticipant(token: $token);

        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId);
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId);

        if (!$proposal) {
            throw new UserError(message: 'Unknown proposal with id: ' . $proposalId);
        }
        if (ProposalPublicationStatus::PUBLISHED !== $proposal->getPublicationStatus()) {
            throw new UserError(message: 'proposal.vote.not-published');
        }
        if (!$step) {
            throw new UserError(message: 'Unknown step with id: ' . $stepId);
        }

        if ($step instanceof CollectStep) {
            // Check if proposal is in step
            if ($step !== $proposal->getProposalForm()->getStep()) {
                throw new UserError(message: 'This proposal is not associated to this collect step.');
            }

            $countParticipantsVotes = $this->proposalCollectVoteRepository->countByTokenAndStep(
                step: $step,
                token: $participant->getToken()
            );
            $vote = (new ProposalCollectVote())->setCollectStep(collectStep: $step);
        } elseif ($step instanceof SelectionStep) {
            if (!\in_array(needle: $step, haystack: $proposal->getSelectionSteps(), strict: true)) {
                throw new UserError(message: 'This proposal is not associated to this selection step.');
            }
            $countParticipantsVotes = $this->proposalSelectionVoteRepository->countByTokenAndStep(
                step: $step,
                token: $participant->getToken()
            );
            $vote = (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step);
        } else {
            throw new UserError(message: 'Wrong step with id: ' . $stepId);
        }

        // Check if step is contributable
        if (!$step->canContribute()) {
            throw new UserError(message: 'This step is no longer contributable.');
        }

        // Check if step is votable
        if (!$step->isVotable()) {
            throw new UserError(message: 'This step is not votable.');
        }

        if ($this->proposalVotePeriodChecker->isVotePeriodOver(proposal: $proposal, step: $step)) {
            throw new UserError(message: 'This proposal no longer accepts votes.');
        }

        // Check if user has reached limit of votes
        if ($step->isNumberOfVotesLimitted() && $countParticipantsVotes >= $step->getVotesLimit()) {
            // when vote limit is reached we need to fetch user votes to refresh the relay cache
            $paginator = new Paginator(fetcher: function () use ($step, $token) {
                $repository
                    = $step instanceof CollectStep
                        ? $this->proposalCollectVoteRepository
                        : $this->proposalSelectionVoteRepository;

                return $repository
                    ->getByTokenAndStep(step: $step, token: $token)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            });
            $connection = $paginator->auto(args: new Argument(), total: $countParticipantsVotes);

            return ['errorCode' => self::VOTE_LIMIT_REACHED, 'votes' => $connection, 'shouldTriggerConsentInternalCommunication' => false];
        }

        try {
            $this->contributionValidator->validatePhoneReusability(contributor: $participant, contribution: $vote, step: $step);
        } catch (ContributorAlreadyUsedPhoneException) {
            return ['errorCode' => self::PHONE_ALREADY_USED, 'shouldTriggerConsentInternalCommunication' => false, 'participant' => $participant];
        }

        $vote
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
            ->setProposal(proposal: $proposal)
            ->setParticipant(participant: $participant)
            ->setPrivate($input->offsetGet(offset: 'anonymously'))
        ;

        if ($step->isVotesRanking()) {
            $vote->setPosition(position: $countParticipantsVotes);
        }

        $this->removePendingVotes(step: $step, participant: $participant);

        $isParticipantMeetingRequirements = false;
        if ($step->getVotesMin() && $countParticipantsVotes + 1 < $step->getVotesMin()) {
            $vote->setCompletedStatus();
        } else {
            $isParticipantMeetingRequirements = $this->participantIsMeetingRequirementsResolver->__invoke(participant: $participant, args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId())]));
            if (!$isParticipantMeetingRequirements) {
                $vote->setIsAccounted(isAccounted: false);
                $vote->setMissingRequirementsStatus();
            } else {
                $vote->setCompletedStatus();
            }
        }

        $errors = $this->validator->validate(value: $vote);
        foreach ($errors as $error) {
            $this->logger->error(message: (string) $error->getMessage());

            throw new UserError(message: (string) $error->getMessage());
        }

        if (ContributionCompletionStatus::COMPLETED === $vote->getCompletionStatus()) {
            $this->proposalVoteAccountHandler->checkIfParticipantVotesAreStillAccounted(
                step: $step,
                vote: $vote,
                participant: $participant,
                isAddingVote: true,
                publishValidatedVotes: $isParticipantMeetingRequirements
            );
        }

        $this->em->persist($vote);

        $hasAlreadyParticipatedInThisProject = $this->participantRepository->findWithContributionsByProjectAndParticipant(project: $step->getProject(), participant: $participant);

        try {
            if ($isParticipantMeetingRequirements && $vote->getIsAccounted() && ContributionCompletionStatus::COMPLETED === $vote->getCompletionStatus()) {
                $participant->recordValidatedParticipation();
            }
            $this->em->flush();
            $this->proposalVoteConfirmation->schedule(vote: $vote);
            $this->proposalVotesDataLoader->invalidate(proposal: $proposal);
            $this->proposalViewerVoteDataLoader->invalidate(proposal: $proposal);
            $this->proposalViewerHasVoteDataLoader->invalidate(proposal: $proposal);

            $this->participantsTotalCountCacheHandler->incrementTotalCount(
                project: $step->getProject(),
                conditionCallBack: fn ($cachedItem) => $cachedItem->isHit() && $isParticipantMeetingRequirements && !$hasAlreadyParticipatedInThisProject && $vote->getIsAccounted(),
            );

            $this->proposalVoteAccountHandler->indexVoteAddition(step: $step, vote: $vote, contributor: $participant, previousVoteCount: $countParticipantsVotes);
            if ($vote->getIsAccounted()) {
                $this->indexer->finishBulk();
            }
        } catch (UniqueConstraintViolationException) {
            return ['errorCode' => self::PROPOSAL_ALREADY_VOTED, 'shouldTriggerConsentInternalCommunication' => false, 'participant' => $participant];
        }

        // Synchronously index for mutation payload
        $this->proposalVotesDataLoader->useElasticsearch = false;
        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: 0), node: $vote);

        $shouldTriggerConsentInternalCommunication = $this->getShouldTriggerConsentInternalCommunication(totalVotesCount: $countParticipantsVotes, consentInternalCommunication: $participant->isConsentInternalCommunication(), votesMin: $step->getVotesMin());

        return [
            'vote' => $vote,
            'voteEdge' => $edge,
            'proposal' => $proposal,
            'participantToken' => $participant->getToken(),
            'shouldTriggerConsentInternalCommunication' => $shouldTriggerConsentInternalCommunication,
            'participant' => $participant,
        ];
    }

    private function getShouldTriggerConsentInternalCommunication(int $totalVotesCount, ?bool $consentInternalCommunication = null, ?int $votesMin = null): bool
    {
        if (!$votesMin) {
            return !$consentInternalCommunication && 0 === $totalVotesCount;
        }

        return !$consentInternalCommunication && $totalVotesCount + 1 === $votesMin;
    }

    private function removePendingVotes(ProposalStepInterface $step, Participant $participant): void
    {
        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        if ($step instanceof SelectionStep) {
            $votes = $this->proposalSelectionVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: false);
        } else {
            $votes = $this->proposalCollectVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: false);
        }

        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        foreach ($votes as $vote) {
            if (ContributionCompletionStatus::MISSING_REQUIREMENTS === $vote->getCompletionStatus()) {
                $this->em->remove($vote);
            }
        }
    }
}
