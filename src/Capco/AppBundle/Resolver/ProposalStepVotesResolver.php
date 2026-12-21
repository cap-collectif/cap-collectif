<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalCurrentVotableStepResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Capco\UserBundle\Entity\User;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class ProposalStepVotesResolver extends AbstractExtension
{
    protected $proposalSelectionVoteRepository;
    protected $selectionStepRepository;
    protected $proposalCollectVoteRepository;
    protected $collectStepRepository;
    protected $proposalRepository;

    public function __construct(
        ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        SelectionStepRepository $selectionStepRepository,
        ProposalCollectVoteRepository $proposalCollectVoteRepository,
        CollectStepRepository $collectStepRepository,
        ProposalRepository $proposalRepository,
        private readonly ProposalCurrentVotableStepResolver $currentVotableStepResolver,
        private readonly PromiseAdapterInterface $promiseAdapter
    ) {
        $this->proposalSelectionVoteRepository = $proposalSelectionVoteRepository;
        $this->selectionStepRepository = $selectionStepRepository;
        $this->proposalCollectVoteRepository = $proposalCollectVoteRepository;
        $this->collectStepRepository = $collectStepRepository;
        $this->proposalRepository = $proposalRepository;
    }

    public function getFilters()
    {
        return [new TwigFilter(name: 'current_votable_step', callable: $this->getFirstVotableStepForProposal(...))];
    }

    public function voteIsPossible($vote): bool
    {
        return $this->checkIntanceOfProposalVote(vote: $vote);
    }

    public function getAmountSpentForVotes(iterable $votes): int
    {
        $spent = 0;
        foreach ($votes as $vote) {
            $spent += $vote->getProposal()->getEstimation();
        }

        return $spent;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCreditsLeftByStepIdForProjectAndUser(Project $project, User $user)
    {
        $steps = $project->getSteps()->map(func: fn ($step) => $step->getStep());
        $creditsLeftByStepId = [];
        foreach ($steps as $step) {
            if (
                ($step instanceof SelectionStep || $step instanceof CollectStep)
                && $step->isBudgetVotable()
            ) {
                $creditsLeft = $step->getBudget();
                if ($creditsLeft > 0 && $user) {
                    $creditsLeft -= $this->getSpentCreditsForContributor(contributor: $user, step: $step);
                }
                $creditsLeftByStepId[$step->getId()] = $creditsLeft;
            }
        }

        return $creditsLeftByStepId;
    }

    public function getVotableStepsForProject(Project $project)
    {
        $collection = $this->selectionStepRepository->getVotableStepsForProject($project);
        $collectSteps = $this->collectStepRepository->getCollectStepsForProject($project);
        if (\count(value: $collectSteps) > 0) {
            $step = $collectSteps[0];
            if ($step->isVotable()) {
                $collection[] = $step;
            }
        }

        return $collection;
    }

    public function getVotableStepsNotFutureForProject(Project $project)
    {
        $steps = [];
        foreach ($this->getVotableStepsForProject(project: $project) as $step) {
            if (!$step->isFuture()) {
                $steps[] = $step;
            }
        }

        return $steps;
    }

    public function getFirstVotableStepForProposal(Proposal $proposal): ?AbstractStep
    {
        $step = null;
        $promise = $this->currentVotableStepResolver
            ->__invoke(proposal: $proposal)
            ->then(onFulfilled: function ($value) use (&$step) {
                $step = $value;
            })
        ;
        $this->promiseAdapter->await(promise: $promise);

        return $step;
    }

    public function hasVotableStepNotFuture(Project $project): bool
    {
        return \count(value: $this->getVotableStepsNotFutureForProject(project: $project)) > 0;
    }

    public function getSpentCreditsForContributor(ContributorInterface $contributor, AbstractStep $step): int
    {
        $votes = [];

        if ($step instanceof SelectionStep) {
            $votes = $this->proposalSelectionVoteRepository->getVotesByStepAndContributor($step, $contributor);
        }
        if ($step instanceof CollectStep) {
            $votes = $this->proposalCollectVoteRepository->getVotesByStepAndContributor($step, $contributor);
        }

        return $this->getAmountSpentForVotes(votes: $votes);
    }

    private function checkIntanceOfProposalVote($vote): bool
    {
        switch (true) {
            case $vote instanceof ProposalSelectionVote:
                $step = $vote->getSelectionStep();
                if (!$step->isBudgetVotable()) {
                    return true;
                }
                $connected = $this->proposalSelectionVoteRepository->findBy([
                    'selectionStep' => $step,
                    'user' => $vote->getUser(),
                ]);
                $anonymous = $this->proposalSelectionVoteRepository->findBy([
                    'selectionStep' => $step,
                    'email' => $vote->getEmail(),
                ]);

                break;

            case $vote instanceof ProposalCollectVote:
                $step = $vote->getCollectStep();
                if (!$step->isBudgetVotable()) {
                    return true;
                }
                $connected = $this->proposalCollectVoteRepository->findBy([
                    'collectStep' => $step,
                    'user' => $vote->getUser(),
                ]);
                $anonymous = $this->proposalCollectVoteRepository->findBy([
                    'collectStep' => $step,
                    'email' => $vote->getEmail(),
                ]);

                break;

            default:
                throw new NotFoundHttpException();
        }

        $proposal = $vote->getProposal();
        $otherVotes = [];
        if ($vote->getUser() && $connected) {
            $otherVotes = $connected;
        } elseif ($vote->getEmail()) {
            $otherVotes = $anonymous;
        }

        if ($step && !$step->isVotable()) {
            return false;
        }

        if ($vote instanceof ProposalSelectionVote || $vote instanceof ProposalCollectVote) {
            if ($step && $step->isBudgetVotable() && $step->getBudget()) {
                $left = $step->getBudget() - $this->getAmountSpentForVotes(votes: $otherVotes);

                return $left >= $proposal->getEstimation();
            }
        }

        return true;
    }
}
