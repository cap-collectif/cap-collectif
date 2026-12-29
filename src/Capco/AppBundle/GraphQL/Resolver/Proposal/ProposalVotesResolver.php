<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Interfaces\VotableStepInterface;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalVotesDataLoader $proposalVotesDataLoader,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(
        Proposal $proposal,
        Argument $args,
        \ArrayObject $context,
        ?User $viewer = null
    ) {
        $disableAcl = $context->offsetExists(key: 'disable_acl') && true === $context->offsetGet(key: 'disable_acl');
        $canIncludeRestrictedVotes = $disableAcl || $viewer?->isSuperAdmin();
        $includeNotAccounted
            = $canIncludeRestrictedVotes && true === $args->offsetGet(offset: 'includeNotAccounted');
        $includeUnpublished
            = $disableAcl || ($canIncludeRestrictedVotes && true === $args->offsetGet(offset: 'includeUnpublished'));
        $includeSecretBallot
            = $disableAcl || ($canIncludeRestrictedVotes && true === $args->offsetGet(offset: 'includeSecretBallot'));
        $key = compact('proposal', 'args', 'includeUnpublished', 'includeNotAccounted');
        $stepId = $args->offsetGet(offset: 'stepId');
        if (null !== $stepId) {
            $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer, context: $context);

            if (!$step instanceof AbstractStep || (!$includeSecretBallot && !$step->canResolverDisplayBallot(viewer: $viewer))) {
                return ConnectionBuilder::empty(extraFields: ['totalPointsCount' => 0]);
            }

            $key['step'] = $step;
        } elseif (!$includeSecretBallot) {
            $key['visibleStepIds'] = $this->getVisibleStepIds(proposal: $proposal, viewer: $viewer);
            if ([] === $key['visibleStepIds']) {
                return ConnectionBuilder::empty(extraFields: ['totalPointsCount' => 0]);
            }
        }

        return $this->proposalVotesDataLoader->load(key: $key);
    }

    /** @return list<string> */
    private function getVisibleStepIds(Proposal $proposal, ?User $viewer): array
    {
        $ids = [];
        foreach ($proposal->getProject()?->getRealSteps() ?? [] as $step) {
            if (!$step instanceof VotableStepInterface || !$step->canResolverDisplayBallot(viewer: $viewer)) {
                continue;
            }

            $id = $step->getId();
            if (null !== $id) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
