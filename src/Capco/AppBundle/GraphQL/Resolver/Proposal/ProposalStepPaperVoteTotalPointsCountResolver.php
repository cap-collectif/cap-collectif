<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalStepPaperVoteTotalPointsCountResolver extends ProposalStepPaperVoteTotalCountResolver implements QueryInterface
{
    public function __invoke(Proposal $proposal, Argument $args, ?User $viewer = null): int
    {
        return $this->count(proposal: $proposal, step: $this->getStep(args: $args, viewer: $viewer), viewer: $viewer);
    }

    private function count(Proposal $proposal, ?AbstractStep $step, ?User $viewer = null): int
    {
        $counter = 0;
        if ($step && !$step->canResolverDisplayBallot(viewer: $viewer)) {
            return $counter;
        }

        foreach ($this->getPaperVotes(proposal: $proposal, step: $step) as $paperVote) {
            $counter += $paperVote->getTotalPointsCount();
        }

        return $counter;
    }
}
