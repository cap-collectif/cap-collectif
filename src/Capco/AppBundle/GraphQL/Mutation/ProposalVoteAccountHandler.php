<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ProposalVoteAccountHandler
{
    public function __construct(
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly EntityManagerInterface $em,
        private readonly Indexer $indexer
    ) {}

    // Use this method after validation but before effective creation or deletion
    public function checkIfUserVotesAreStillAccounted(
        AbstractStep $step,
        AbstractVote $vote,
        User $user,
        bool $isAddingVote,
        bool $updateSearchIndex = true
    ): bool {
        $isAccounted = true;
        $isSelectionStep = $step instanceof SelectionStep;

        if ($isSelectionStep || $step instanceof CollectStep) {
            $votesMin = $step->getVotesMin();
            // Check if user has voted at least VotesMin times
            $userVotes = $this->getUserVotesFromSpecificClass(step: $step, user: $user);
            // -1 or +1 corresponds to the vote being removed or added
            $isAccounted = null === $votesMin || $votesMin <= \count(value: $userVotes) + ($isAddingVote ? 1 : -1);
            foreach ($userVotes as $userVote) {
                $userVote->setIsAccounted(isAccounted: $isAccounted);
                $this->proposalVotesDataLoader->invalidate(proposal: $userVote->getProposal());
                if ($updateSearchIndex) {
                    $this->indexer->index(entityFQN: AbstractVote::class, identifier: $userVote->getId());
                }
            }
            $vote->setIsAccounted(isAccounted: $isAccounted);
            if ($updateSearchIndex) {
                $this->indexer->finishBulk();
            }
        }

        return $isAccounted;
    }

    public function checkIfParticipantVotesAreStillAccounted(
        ProposalStepInterface $step,
        AbstractVote $vote,
        Participant $participant,
        bool $isAddingVote,
        bool $updateSearchIndex = true,
        bool $publishValidatedVotes = false
    ): void {
        $min = $step->getVotesMin();

        $existingVotes = $this->getParticipantVotesFromSpecificClass(step: $step, participant: $participant, published: !$publishValidatedVotes);
        if ($publishValidatedVotes) {
            $existingVotes = array_filter(
                array: $existingVotes,
                callback: static fn (AbstractVote $existingVote): bool => ContributionCompletionStatus::COMPLETED === $existingVote->getCompletionStatus()
            );
        }
        $voteCount = \count(value: $existingVotes);
        if (!$isAddingVote) {
            --$voteCount;
        } elseif (!\in_array(needle: $vote, haystack: $existingVotes, strict: true)) {
            ++$voteCount;
        }
        $isAccounted = null === $min || $min <= $voteCount;

        foreach ($existingVotes as $existingVote) {
            if ($isAccounted && $publishValidatedVotes && !$existingVote->isPublished()) {
                $existingVote->setPublishedAt(publishedAt: new \DateTime());
            }
            $existingVote->setIsAccounted(isAccounted: $isAccounted);
            $this->proposalVotesDataLoader->invalidate(proposal: $existingVote->getProposal());
            if ($updateSearchIndex) {
                $this->indexer->index(entityFQN: AbstractVote::class, identifier: $existingVote->getId());
            }
        }

        $vote->setIsAccounted(isAccounted: $isAccounted);
    }

    public function indexVoteAddition(
        CollectStep|SelectionStep $step,
        AbstractVote $vote,
        Participant|User $contributor,
        int $previousVoteCount
    ): void {
        if ($step->isVotesRanking() && $vote->getIsAccounted() && $step->getVotesMin() === $previousVoteCount + 1) {
            // The indexed points use SQL totals, so rebuild the ballot after its votes are persisted.
            $this->indexBallot(step: $step, contributor: $contributor);

            return;
        }

        $this->indexer->index(entityFQN: AbstractVote::class, identifier: $vote->getId());
    }

    public function indexBallot(CollectStep|SelectionStep $step, Participant|User $contributor): void
    {
        $ballot = $contributor instanceof User
            ? $this->getUserVotesFromSpecificClass(step: $step, user: $contributor)
            : $this->getParticipantVotesFromSpecificClass(step: $step, participant: $contributor);
        foreach ($ballot as $ballotVote) {
            $this->indexer->index(entityFQN: AbstractVote::class, identifier: $ballotVote->getId());
        }
    }

    public function checkIfMediatorParticipantVotesAreStillAccounted(
        SelectionStep $step,
        Mediator $mediator,
        Participant $participant,
        User $viewer,
        bool $hasNewVotes
    ): bool {
        $isMeetingRequirements = $this->participantIsMeetingRequirementsResolver->__invoke(
            participant: $participant,
            args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId())]),
            viewer: $viewer
        );

        $minimumVote = $step->getVotesMin() ?? 0;

        /** @var array<ProposalSelectionVote> $proposalSelectionVotes */
        $proposalSelectionVotes = $this->proposalSelectionVoteRepository->findBy(criteria: [
            'mediator' => $mediator,
            'participant' => $participant,
        ]);

        $isAccounted = $minimumVote <= \count(value: $proposalSelectionVotes) && $isMeetingRequirements;
        $newlyAccounted = false;
        foreach ($proposalSelectionVotes as $proposalSelectionVote) {
            $newlyAccounted = $newlyAccounted || ($isAccounted && !$proposalSelectionVote->getIsAccounted());
            $proposalSelectionVote->setIsAccounted(isAccounted: $isAccounted);
        }

        if ($isAccounted && ($hasNewVotes || $newlyAccounted)) {
            $participant->recordValidatedParticipation();
        }
        $this->em->flush();

        return $isAccounted;
    }

    /**
     * @return Paginator<ProposalCollectVote|ProposalSelectionVote>
     */
    private function getUserVotesFromSpecificClass(AbstractStep $step, User $user): Paginator
    {
        if ($step instanceof SelectionStep) {
            return $this->proposalSelectionVoteRepository->getByAuthorAndStep(author: $user, step: $step);
        }
        if ($step instanceof CollectStep) {
            return $this->proposalCollectVoteRepository->getByAuthorAndStep(author: $user, step: $step);
        }
        $class = $step::class;

        throw new \RuntimeException(message: "AbstractStep type {$class} not handled in getVotesFromSpecificClass");
    }

    /**
     * @return array<ProposalCollectVote|ProposalSelectionVote>
     */
    private function getParticipantVotesFromSpecificClass(ProposalStepInterface $step, Participant $participant, bool $published = true): array
    {
        if ($step instanceof SelectionStep) {
            return $this->proposalSelectionVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: $published);
        }
        if ($step instanceof CollectStep) {
            return $this->proposalCollectVoteRepository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: $published);
        }

        return [];
    }
}
