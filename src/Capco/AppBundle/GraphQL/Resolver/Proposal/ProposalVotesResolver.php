<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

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
        $includeNotAccounted = true === $args->offsetGet(offset: 'includeNotAccounted');
        $includeUnpublished
            = true === $args->offsetGet(offset: 'includeUnpublished')
            || ($context->offsetExists(key: 'disable_acl') && true === $context->offsetGet(key: 'disable_acl'));
        $includeSecretBallot
            = true === $args->offsetGet(offset: 'includeSecretBallot')
            || ($context->offsetExists(key: 'disable_acl') && true === $context->offsetGet(key: 'disable_acl'));
        $step = null;
        if ($args->offsetExists(offset: 'stepId') && $args->offsetGet(offset: 'stepId')) {
            $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $args->offsetGet(offset: 'stepId'), userOrAnon: $viewer, context: $context);
        }

        if ($step instanceof AbstractStep) {
            if (!$this->resolveSecretBallot(step: $step, viewer: $viewer, includeSecretBallot: $includeSecretBallot)) {
                return ConnectionBuilder::empty(extraFields: ['totalPointsCount' => 0]);
            }

            return $this->proposalVotesDataLoader->load(
                key: compact('proposal', 'step', 'args', 'includeUnpublished', 'includeNotAccounted')
            );
        }

        return $this->proposalVotesDataLoader->load(
            key: compact('proposal', 'args', 'includeUnpublished', 'includeNotAccounted')
        );
    }

    private function resolveSecretBallot(
        AbstractStep $step,
        $viewer,
        bool $includeSecretBallot = false
    ): bool {
        return $includeSecretBallot || $step->canResolverDisplayBallot(viewer: $viewer);
    }
}
