<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ViewerCanSeeProposalDecisionResolver
{
    use ResolverTrait;

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    public function __invoke($viewer, Proposal $proposal, ?\ArrayObject $context = null): bool
    {
        return $this->isGranted(viewer: $viewer, proposal: $proposal, context: $context);
    }

    public function isGranted($viewer, Proposal $proposal, ?\ArrayObject $context = null): bool
    {
        if ($this->isACLDisabled(context: $context)) {
            return true;
        }
        $this->preventNullableViewer(viewer: $viewer);

        return $this->authorizationChecker->isGranted(
            ProposalAnalysisRelatedVoter::VIEW,
            $proposal
        );
    }
}
