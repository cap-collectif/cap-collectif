<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerHasVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerVoteDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class RemoveProposalSmsVoteMutation implements MutationInterface
{
    use MutationTrait;

    public const PARTICIPANT_NOT_FOUND = 'PARTICIPANT_NOT_FOUND';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalViewerVoteDataLoader $proposalViewerVoteDataLoader,
        private readonly ProposalViewerHasVoteDataLoader $proposalViewerHasVoteDataLoader,
        private readonly Indexer $indexer,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ParticipantHelper $participantHelper,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly ParticipantRepository $participantRepository,
        private readonly ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
    ) {}

    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $proposalId = $input->offsetGet(offset: 'proposalId');
        $stepId = $input->offsetGet(offset: 'stepId');
        $token = $input->offsetGet(offset: 'token');

        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId);
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId);

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $token);
        } catch (ParticipantNotFoundException) {
            return ['errorCode' => self::PARTICIPANT_NOT_FOUND];
        }

        if (!$proposal) {
            throw new UserError(message: 'Unknown proposal with id: ' . $proposalId);
        }
        if (!$step) {
            throw new UserError(message: 'Unknown step with id: ' . $stepId);
        }

        if ($step instanceof CollectStep) {
            $currentVote = $this->proposalCollectVoteRepository->findOneBy(criteria: [
                'participant' => $participant,
                'proposal' => $proposal,
                'collectStep' => $step,
            ]);
        } elseif ($step instanceof SelectionStep) {
            $currentVote = $this->proposalSelectionVoteRepository->findOneBy(criteria: [
                'participant' => $participant,
                'proposal' => $proposal,
                'selectionStep' => $step,
            ]);
        } else {
            throw new UserError(message: 'Wrong step with id: ' . $stepId);
        }

        if (!$currentVote instanceof AbstractVote) {
            throw new UserError(message: 'You have not voted for this proposal in this step.');
        }

        if (!$step->isOpen()) {
            throw new UserError(message: 'This step is no longer contributable.');
        }

        return $this->removeVote(currentVote: $currentVote, step: $step, participant: $participant);
    }

    /** @return array{proposal: Proposal, previousVoteId: int|string, step: CollectStep|SelectionStep, participant: Participant} */
    public function removeVote(
        AbstractVote $currentVote,
        CollectStep|SelectionStep $step,
        Participant $participant,
        bool $updateSearchIndex = true,
    ): array {
        $this->removePendingVotes(step: $step, participant: $participant);

        $this->proposalVoteAccountHandler->checkIfParticipantVotesAreStillAccounted(
            step: $step,
            vote: $currentVote,
            participant: $participant,
            isAddingVote: false,
            updateSearchIndex: $updateSearchIndex,
        );

        $previousVoteId = $currentVote->getId();
        $wasAccounted = $currentVote->getIsAccounted();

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
        }

        $this->proposalVotesDataLoader->invalidate(proposal: $proposal);
        $this->proposalViewerVoteDataLoader->invalidate(proposal: $proposal);
        $this->proposalViewerHasVoteDataLoader->invalidate(proposal: $proposal);

        $hasAlreadyParticipatedInThisProject = $this->participantRepository->findWithContributionsByProjectAndParticipant(project: $step->getProject(), participant: $participant);
        $this->participantsTotalCountCacheHandler->decrementTotalCount(
            project: $step->getProject(),
            conditionCallBack: fn ($cachedItem) => $cachedItem->isHit() && !$hasAlreadyParticipatedInThisProject && $wasAccounted
        );

        // Synchronously index for mutation payload
        $this->proposalVotesDataLoader->useElasticsearch = false;

        return [
            'proposal' => $proposal,
            'previousVoteId' => $previousVoteId,
            'step' => $step,
            'participant' => $participant,
        ];
    }

    private function removePendingVotes(AbstractStep $step, Participant $participant): void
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
            $votes = $this->proposalSelectionVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: false);
        } else {
            $votes = $this->proposalCollectVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: false);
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
