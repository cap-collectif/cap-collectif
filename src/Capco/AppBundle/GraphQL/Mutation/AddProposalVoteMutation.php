<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Requirement;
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
use Capco\AppBundle\GraphQL\DataLoader\User\ViewerProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Service\ContributionValidator;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Capco\AppBundle\Service\ProposalVotePeriodChecker;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AddProposalVoteMutation implements MutationInterface
{
    use MutationTrait;

    public const PHONE_ALREADY_USED = 'PHONE_ALREADY_USED';
    public const CONTRIBUTION_NOT_ALLOWED = 'CONTRIBUTION_NOT_ALLOWED';
    public const VOTE_LIMIT_REACHED = 'VOTE_LIMIT_REACHED';
    public const NOT_ENOUGH_CREDITS = 'NOT_ENOUGH_CREDITS';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly StepRequirementsResolver $resolver,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalViewerVoteDataLoader $proposalViewerVoteDataLoader,
        private readonly ProposalViewerHasVoteDataLoader $proposalViewerHasVoteDataLoader,
        private readonly ViewerProposalVotesDataLoader $viewerProposalVotesDataLoader,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly RequestGuesserInterface $requestGuesser,
        private readonly ContributionValidator $contributionValidator,
        private readonly Indexer $indexer,
        private readonly UserRepository $userRepository,
        private readonly ProposalVotePeriodChecker $proposalVotePeriodChecker,
        private readonly ProposalVoteConfirmation $proposalVoteConfirmation,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);
        $proposalId = $input->offsetGet(offset: 'proposalId');
        $stepId = $input->offsetGet(offset: 'stepId');
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $user);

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

            $countUserVotes = $this->proposalCollectVoteRepository->countVotesByStepAndUser(
                step: $step,
                user: $user
            );
            $vote = (new ProposalCollectVote())->setCollectStep(collectStep: $step);
        } elseif ($step instanceof SelectionStep) {
            if (!\in_array(needle: $step, haystack: $proposal->getSelectionSteps(), strict: true)) {
                throw new UserError(message: 'This proposal is not associated to this selection step.');
            }
            $countUserVotes = $this->proposalSelectionVoteRepository->countVotesByStepAndUser(
                step: $step,
                user: $user
            );
            $vote = (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step);
        } else {
            throw new UserError(message: 'Wrong step with id: ' . $stepId);
        }

        // Check if step is contributable
        if (!$this->canContributeAgain(step: $step, user: $user)) {
            return ['errorCode' => self::CONTRIBUTION_NOT_ALLOWED, 'shouldTriggerConsentInternalCommunication' => false];
        }

        // Check if step is votable
        if (!$step->isVotable()) {
            throw new UserError(message: 'This step is not votable.');
        }

        if ($this->proposalVotePeriodChecker->isVotePeriodOver(proposal: $proposal, step: $step)) {
            throw new UserError(message: 'This proposal no longer accepts votes.');
        }

        // Check if user has reached limit of votes
        if ($step->isNumberOfVotesLimitted() && $countUserVotes >= $step->getVotesLimit()) {
            return ['errorCode' => self::VOTE_LIMIT_REACHED, 'shouldTriggerConsentInternalCommunication' => false];
        }

        try {
            $this->contributionValidator->validatePhoneReusability(contributor: $user, contribution: $vote, step: $step);
        } catch (ContributorAlreadyUsedPhoneException) {
            return ['errorCode' => self::PHONE_ALREADY_USED, 'shouldTriggerConsentInternalCommunication' => false];
        }

        $votesMin = $step->getVotesMin();
        if ($votesMin && $countUserVotes + 1 < $votesMin) {
            $vote->setCompletedStatus();
        } else {
            $isViewerMeetingRequirements = $this->resolver->viewerMeetsTheRequirementsResolver(user: $user, step: $step);
            if (!$isViewerMeetingRequirements) {
                $vote->setIsAccounted(isAccounted: false);
                $vote->setMissingRequirementsStatus();
            } else {
                $vote->setCompletedStatus();
            }
        }

        $vote
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
            ->setUser(author: $user)
            ->setPrivate($input->offsetGet(offset: 'anonymously'))
            ->setProposal($proposal)
        ;

        if ($step->isVotesRanking()) {
            $vote->setPosition(position: $countUserVotes);
        }

        $this->removePendingVotes(step: $step, viewer: $user);

        $errors = $this->validator->validate(value: $vote);
        foreach ($errors as $error) {
            if ('proposal.vote.not_enough_credits' === $error->getMessage()) {
                return ['errorCode' => self::NOT_ENOUGH_CREDITS, 'shouldTriggerConsentInternalCommunication' => false];
            }

            $this->logger->error(message: (string) $error->getMessage());

            throw new UserError(message: (string) $error->getMessage());
        }

        $isCompleted = ContributionCompletionStatus::COMPLETED === $vote->getCompletionStatus();

        if ($isCompleted) {
            $this->proposalVoteAccountHandler->checkIfUserVotesAreStillAccounted(step: $step, vote: $vote, user: $user, isAddingVote: true);
        }
        $hasAlreadyParticipatedInThisProject = $this->userRepository->findWithContributionsByProjectAndParticipant(project: $step->getProject(), user: $user);

        $this->em->persist($vote);

        $shouldIncrementProjectContributorsTotalCount = !$hasAlreadyParticipatedInThisProject && $vote->getIsAccounted();

        try {
            $this->em->flush();
            $this->proposalVoteConfirmation->schedule(vote: $vote);

            $this->proposalVotesDataLoader->invalidate(proposal: $proposal);
            $this->proposalViewerVoteDataLoader->invalidate(proposal: $proposal);
            $this->proposalViewerHasVoteDataLoader->invalidate(proposal: $proposal);
            $this->viewerProposalVotesDataLoader->invalidate(user: $user);
            $this->proposalVoteAccountHandler->indexVoteAddition(step: $step, vote: $vote, contributor: $user, previousVoteCount: $countUserVotes);
            $this->indexer->index(entityFQN: User::class, identifier: $user->getId());
            if ($vote->getIsAccounted()) {
                $this->indexer->finishBulk();
            }
        } catch (UniqueConstraintViolationException) {
            throw new UserError(message: 'proposal.vote.already_voted');
        }

        // Synchronously index for mutation payload
        $this->proposalVotesDataLoader->useElasticsearch = false;
        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: 0), node: $vote);

        $shouldTriggerConsentInternalCommunication = $this->getShouldTriggerConsentInternalCommunication(totalVotesCount: $countUserVotes, consentInternalCommunication: $user->isConsentInternalCommunication(), votesMin: $votesMin);

        return [
            'vote' => $vote,
            'viewer' => $user,
            'voteEdge' => $edge,
            'proposal' => $proposal,
            'shouldTriggerConsentInternalCommunication' => $shouldTriggerConsentInternalCommunication,
            'shouldIncrementProjectContributorsTotalCount' => $shouldIncrementProjectContributorsTotalCount,
        ];
    }

    private function getShouldTriggerConsentInternalCommunication(int $totalVotesCount, ?bool $consentInternalCommunication = null, ?int $votesMin = null): bool
    {
        if (!$votesMin) {
            return !$consentInternalCommunication && 0 === $totalVotesCount;
        }

        return !$consentInternalCommunication && $totalVotesCount + 1 === $votesMin;
    }

    private function removePendingVotes(ProposalStepInterface $step, User $viewer): void
    {
        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        if ($step instanceof SelectionStep) {
            $votes = $this->proposalSelectionVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $viewer, published: false);
        } else {
            $votes = $this->proposalCollectVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $viewer, published: false);
        }

        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        foreach ($votes as $vote) {
            if (ContributionCompletionStatus::MISSING_REQUIREMENTS === $vote->getCompletionStatus()) {
                $this->em->remove($vote);
            }
        }
    }

    private function canContributeAgain(ProposalStepInterface $step, User $user): bool
    {
        $hasEmailVerifiedRequirement = $step->getRequirements()->filter(fn (Requirement $requirement) => Requirement::EMAIL_VERIFIED === $requirement->getType())->count() > 0;

        if (!$hasEmailVerifiedRequirement) {
            return $step->canContribute($user);
        }

        $existingParticipantAlreadyContributedWithSameEmail = null;
        if ($step instanceof SelectionStep) {
            $existingParticipantAlreadyContributedWithSameEmail = \count(value: $this->proposalSelectionVoteRepository->findByParticipantEmail(participantEmail: $user->getEmail(), step: $step)) > 0;
        } elseif ($step instanceof CollectStep) {
            $existingParticipantAlreadyContributedWithSameEmail = \count(value: $this->proposalCollectVoteRepository->findByParticipantEmail(participantEmail: $user->getEmail(), step: $step)) > 0;
        }

        if ($existingParticipantAlreadyContributedWithSameEmail) {
            return false;
        }

        return true;
    }
}
