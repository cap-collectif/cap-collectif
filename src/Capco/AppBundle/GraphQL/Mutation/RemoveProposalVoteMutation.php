<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerHasVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\User\ViewerProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class RemoveProposalVoteMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalRepository $proposalRepo,
        private readonly AbstractStepRepository $stepRepo,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalViewerVoteDataLoader $proposalViewerVoteDataLoader,
        private readonly ProposalViewerHasVoteDataLoader $proposalViewerHasVoteDataLoader,
        private readonly ViewerProposalVotesDataLoader $viewerProposalVotesDataLoader,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly Indexer $indexer,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly UserRepository $userRepository,
    ) {}

    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'proposalId'), userOrAnon: $user);
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'stepId'), userOrAnon: $user);

        if (!$proposal) {
            throw new UserError(message: 'Unknown proposal with id: ' . $input->offsetGet(offset: 'proposalId'));
        }
        if (!$step) {
            throw new UserError(message: 'Unknown step with id: ' . $input->offsetGet(offset: 'stepId'));
        }

        $currentVote = null;
        if ($step instanceof CollectStep) {
            $currentVote = $this->proposalCollectVoteRepository->findOneBy(criteria: [
                'user' => $user,
                'proposal' => $proposal,
                'collectStep' => $step,
            ]);
        } elseif ($step instanceof SelectionStep) {
            $currentVote = $this->proposalSelectionVoteRepository->findOneBy(criteria: [
                'user' => $user,
                'proposal' => $proposal,
                'selectionStep' => $step,
            ]);
        } else {
            throw new UserError(message: 'Wrong step with id: ' . $input->offsetGet(offset: 'stepId'));
        }

        if (!$currentVote instanceof AbstractVote) {
            throw new UserError(message: 'You have not voted for this proposal in this step.');
        }

        // Check if step is contributable
        if (!$step->canContribute(user: $user)) {
            throw new UserError(message: 'This step is no longer contributable.');
        }

        return $this->removeVote(currentVote: $currentVote, step: $step, user: $user);
    }

    /** @return array{viewer: User, proposal: Proposal, previousVoteId: int|string, areRemainingVotesAccounted: bool, step: CollectStep|SelectionStep, shouldDecrementContributorsTotalCount: bool} */
    public function removeVote(
        AbstractVote $currentVote,
        CollectStep|SelectionStep $step,
        User $user,
        bool $updateSearchIndex = true,
    ): array {
        $isAccounted = $this->proposalVoteAccountHandler->checkIfUserVotesAreStillAccounted(
            step: $step,
            vote: $currentVote,
            user: $user,
            isAddingVote: false,
            updateSearchIndex: $updateSearchIndex,
        );

        $this->removePendingVotes(step: $step, viewer: $user);

        $previousVoteId = $currentVote->getId();

        $proposal = $currentVote->getProposal();
        \assert(assertion: $proposal instanceof Proposal);
        if ($updateSearchIndex) {
            $this->indexer->remove(entityFQN: ClassUtils::getClass(object: $currentVote), identifier: $previousVoteId);
        }
        $this->em->remove($currentVote);
        $this->em->flush();
        if ($updateSearchIndex) {
            $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
            $this->indexer->finishBulk();
            $this->indexer->index(entityFQN: User::class, identifier: $user->getId());
            $this->indexer->finishBulk();
        }

        $this->proposalVotesDataLoader->invalidate(proposal: $proposal);
        $this->proposalViewerVoteDataLoader->invalidate(proposal: $proposal);
        $this->proposalViewerHasVoteDataLoader->invalidate(proposal: $proposal);
        $this->viewerProposalVotesDataLoader->invalidate(user: $user);

        // Synchronously index for mutation payload
        $this->proposalVotesDataLoader->useElasticsearch = false;

        $shouldDecrementContributorsTotalCount = $this->userRepository->findWithContributionsByProjectAndParticipant(project: $step->getProject(), user: $user);

        return [
            'viewer' => $user,
            'proposal' => $proposal,
            'previousVoteId' => $previousVoteId,
            'areRemainingVotesAccounted' => $isAccounted,
            'step' => $step,
            'shouldDecrementContributorsTotalCount' => !$shouldDecrementContributorsTotalCount,
        ];
    }

    private function removePendingVotes(AbstractStep $step, User $viewer): void
    {
        if (!$step instanceof CollectStep && !$step instanceof SelectionStep) {
            return;
        }

        if (null === $step->getVotesMin()) {
            return;
        }

        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        if ($step instanceof SelectionStep) {
            $votes = $this->proposalSelectionVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $viewer, published: false);
        } else {
            $votes = $this->proposalCollectVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $viewer, published: false);
        }

        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        if ($step->getVotesMin() === \count(value: $votes)) {
            foreach ($votes as $vote) {
                if (ContributionCompletionStatus::MISSING_REQUIREMENTS === $vote->getCompletionStatus()) {
                    $this->em->remove($vote);
                }
            }
        }
    }
}
