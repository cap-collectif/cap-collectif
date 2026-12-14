<?php

namespace Capco\AppBundle\Service\ParticipationWorkflow;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Doctrine\ORM\EntityManagerInterface;

class VotesReconcilier extends ContributionsReconcilier
{
    public function __construct(
        EntityManagerInterface $em,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly SelectionStepRepository $selectionStepRepository,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly Indexer $indexer,
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
    ) {
        parent::__construct(em: $em);
    }

    public function reconcile(Participant $participant, ContributorInterface $contributorTarget): void
    {
        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        $selectionSteps = $this->selectionStepRepository->findByParticipantWithVotes(participant: $participant);
        $collectSteps = $this->collectStepRepository->findByParticipantWithVotes(participant: $participant);

        $steps = array_merge($selectionSteps, $collectSteps);

        /** * @var SelectionStep $step  */
        foreach ($steps as $step) {
            if ($step->isClosed()) {
                continue;
            }

            if (!$this->canReconcileForStep(step: $step, participant: $participant, contributorTarget: $contributorTarget)) {
                continue;
            }

            $this->reconcileByStep(step: $step, participant: $participant, contributorTarget: $contributorTarget);
        }

        SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $contributorTarget, source: $participant);
    }

    public function reconcileByStep(ProposalStepInterface $step, Participant $participant, ContributorInterface $contributorTarget): void
    {
        $repository = $step instanceof CollectStep ? $this->proposalCollectVoteRepository : $this->proposalSelectionVoteRepository;

        $votesRanking = $step->isVotesRanking();
        $budget = $step->getBudget();

        $votesMin = $step->getVotesMin();
        $votesMinEnabled = null !== $votesMin;

        $votesLimit = $step->getVotesLimit();
        $votesLimitEnabled = null !== $votesLimit;

        /** * @var array<ProposalSelectionVote> $participantVotes  */
        $targetContributorVotes = $repository->getVotesByStepAndContributor(step: $step, contributor: $contributorTarget, published: false);

        /** * @var array<ProposalSelectionVote> $participantVotes  */
        $participantVotes = $repository->getVotesByStepAndContributor(step: $step, contributor: $participant, published: false);

        $targetContributorHasReachedVotesMin = $votesMinEnabled && \count(value: $targetContributorVotes) >= $votesMin;
        $targetContributorHasReachedVotesLimit = $votesLimitEnabled && \count(value: $targetContributorVotes) === $votesLimit;

        $participantHasReachedVoteMin = $votesMinEnabled && \count(value: $participantVotes) >= $votesMin;
        $participantHasReachedVotesLimit = $votesLimitEnabled && \count(value: $participantVotes) === $votesLimit;

        $targetContributorVotesProposalsMap = [];
        foreach ($targetContributorVotes as $targetContributorVote) {
            $targetContributorVotesProposalsMap[$targetContributorVote->getProposal()->getId()] = $targetContributorVote;
        }
        $targetContributorVotesProposals = array_keys(array: $targetContributorVotesProposalsMap);

        switch (true) {
            /*
             * max = 2
             * user => A
             * participant => B C
             * result => B C
             */
            case $votesLimitEnabled && !$targetContributorHasReachedVotesLimit && $participantHasReachedVotesLimit:
                foreach ($targetContributorVotes as $targetContributorVote) {
                    $this->em->remove($targetContributorVote);
                }
                $this->em->flush();
                foreach ($participantVotes as $vote) {
                    $vote->setContributor(contributor: $contributorTarget);
                }
                $this->em->flush();

                break;

                /*
                 * min = 2
                 * max = 4
                 * user => A B
                 * participant => C D
                 * result => A B C D
                 * Sum of both unique votes are within the max, so we can add the votes to the user
                 */
            case $votesMinEnabled && $votesLimitEnabled && $targetContributorHasReachedVotesMin && !$targetContributorHasReachedVotesLimit && $participantHasReachedVoteMin && !$participantHasReachedVotesLimit:
                ['uniqueVotes' => $uniqueVotes, 'duplicateVotes' => $duplicateVotes] = $this->getUniqueAndDuplicateVotes(targetContributorVotes: $targetContributorVotes, participantVotes: $participantVotes);

                if ($budget) {
                    /*
                     * budget = 1000
                     * min = 2
                     * max = 4
                     * user => A(400) B(400)
                     * participant => C(300) D(100)
                     * result => A(400) B(400) = 800
                     */
                    $sumEstimation = array_reduce(array: $uniqueVotes, callback: fn ($acc, $vote) => $acc + $vote->getProposal()->getEstimation(), initial: 0);

                    if ($sumEstimation > $budget) {
                        foreach ($participantVotes as $participantVote) {
                            $this->em->remove($participantVote);
                        }
                        $this->em->flush();

                        break;
                    }
                }

                /*
                 * votesRanking = true
                 * min = 2
                 * max = 4
                 * user => A(4pts) B(3pts)
                 * participant => C(4pts) D(3pts)
                 * result => A(4pts) B(3pts)
                 */
                if ($votesRanking) {
                    foreach ($participantVotes as $participantVote) {
                        $this->em->remove($participantVote);
                    }
                    $this->em->flush();

                    break;
                }

                /*
                 * min = 2
                 * max = 4
                 * user => A B C D
                 * participant => D E
                 * result => A B C D
                 */
                if (\count(value: $uniqueVotes) > $votesLimit) {
                    foreach ($participantVotes as $participantVote) {
                        $this->em->remove($participantVote);
                    }
                    $this->em->flush();

                    break;
                }

                foreach ($duplicateVotes as $duplicateVote) {
                    $this->em->remove($duplicateVote);
                    $this->em->flush();
                }
                foreach ($uniqueVotes as $vote) {
                    $vote->setContributor(contributor: $contributorTarget);
                }
                $this->em->flush();

                break;

                /*
                 * max = 3
                 * user => A B C
                 * participant => D
                 * result => A B C
                 */
            case $targetContributorHasReachedVotesLimit:
                foreach ($participantVotes as $vote) {
                    $this->em->remove($vote);
                }

                break;

                /*
                 * votesRanking = true
                 * min = 2
                 * max = 3
                 * user => A(5pts)
                 * participant => C(5pts) D(4pts)
                 * result => C(5pts) D(4pts)
                 */
            case !$targetContributorHasReachedVotesMin && $participantHasReachedVoteMin && $votesRanking:
                foreach ($participantVotes as $participantVote) {
                    $participantVote->setContributor(contributor: $contributorTarget);
                }
                foreach ($targetContributorVotes as $targetContributorVote) {
                    $this->em->remove($targetContributorVote);
                }
                $this->em->flush();

                break;

            default:
                if ($budget) {
                    ['uniqueVotes' => $uniqueVotes] = $this->getUniqueAndDuplicateVotes(targetContributorVotes: $targetContributorVotes, participantVotes: $participantVotes);
                    $sumEstimation = array_reduce(array: $uniqueVotes, callback: fn ($acc, $vote) => $acc + $vote->getProposal()->getEstimation(), initial: 0);

                    if ($sumEstimation > $budget) {
                        foreach ($participantVotes as $participantVote) {
                            $this->em->remove($participantVote);
                        }
                        $this->em->flush();

                        break;
                    }
                }

                $targetContributorVotesCount = \count(value: $targetContributorVotes);
                foreach ($participantVotes as $vote) {
                    $proposalId = $vote->getProposal()->getId();
                    $isDuplicateVote = \in_array(needle: $proposalId, haystack: $targetContributorVotesProposals, strict: true);
                    if ($isDuplicateVote) {
                        $targetContributorVote = $targetContributorVotesProposalsMap[$vote->getProposal()->getId()];

                        if ($votesRanking && null !== $targetContributorVote->getPosition()) {
                            $vote->setPosition(position: $targetContributorVote->getPosition());
                        }

                        $this->em->remove($targetContributorVote);
                        $this->indexer->remove(entityFQN: AbstractVote::class, identifier: $targetContributorVote->getId());
                        $this->em->flush();
                    }

                    if ($votesRanking && !$isDuplicateVote) {
                        $vote->setPosition(position: $targetContributorVotesCount);
                    }

                    $vote->setContributor(contributor: $contributorTarget);
                }
                $this->indexer->finishBulk();
                $this->em->flush();
        }
        $this->em->flush();
        $votes = $repository->getVotesByStepAndContributor(step: $step, contributor: $contributorTarget, published: false);
        $isAccounted = null === $votesMin || \count(value: $votes) >= $votesMin;
        foreach ($votes as $vote) {
            $vote->setIsAccounted(isAccounted: $isAccounted);
            $this->proposalVotesDataLoader->invalidate(proposal: $vote->getProposal());
        }
        $this->em->flush();
        foreach ($votes as $vote) {
            $this->indexer->index(entityFQN: AbstractVote::class, identifier: $vote->getId());
        }
        $this->indexer->finishBulk();
    }

    /**
     * @param array< ProposalCollectVote|ProposalSelectionVote > $targetContributorVotes
     * @param array< ProposalCollectVote|ProposalSelectionVote > $participantVotes
     *
     * @return array{'uniqueVotes': array<ProposalCollectVote|ProposalSelectionVote>, 'duplicateVotes': array<ProposalCollectVote|ProposalSelectionVote>}
     */
    private function getUniqueAndDuplicateVotes(array $targetContributorVotes, array $participantVotes): array
    {
        $proposalIds = [];
        $uniqueVotes = [];
        $duplicateVotes = [];
        $allVotes = array_merge($participantVotes, $targetContributorVotes);

        foreach ($allVotes as $vote) {
            $proposalId = $vote->getProposal()->getId();
            if (!\in_array(needle: $proposalId, haystack: $proposalIds, strict: true)) {
                $uniqueVotes[] = $vote;
                $proposalIds[] = $proposalId;
            } else {
                $duplicateVotes[] = $vote;
            }
        }

        return ['uniqueVotes' => $uniqueVotes, 'duplicateVotes' => $duplicateVotes];
    }
}
