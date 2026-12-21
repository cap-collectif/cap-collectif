<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalVotableStepsResolver implements QueryInterface
{
    /** @return list<AbstractStep> */
    public function __invoke(Proposal $proposal): iterable
    {
        $result = [];
        $collect = $proposal->getStep();
        if ($collect && $collect->isVotable()) {
            $result[] = $collect;
        }

        /** @var Selection $selection */
        foreach ($proposal->getSelections() as $selection) {
            if ($selection->getStep()->isVotable()) {
                $result[] = $selection->getStep();
            }
        }

        return $result;
    }
}
