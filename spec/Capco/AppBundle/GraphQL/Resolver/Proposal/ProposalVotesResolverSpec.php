<?php

namespace spec\Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalVotesResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use PhpSpec\ObjectBehavior;

class ProposalVotesResolverSpec extends ObjectBehavior
{
    public function it_is_initializable()
    {
        $this->shouldHaveType(ProposalVotesResolver::class);
    }

    public function let(
        ProposalVotesDataLoader $proposalVotesDataLoader,
        GlobalIdResolver $globalIdResolver
    ): void {
        $this->beConstructedWith($proposalVotesDataLoader, $globalIdResolver);
    }

    public function it_should_return_empty_connection(
        Proposal $proposal,
        \ArrayObject $context,
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        AbstractStep $step
    ) {
        $args = new Argument();
        $viewer->isAdmin()->willReturn(false);
        $viewer->isSuperAdmin()->willReturn(false);
        $args->offsetSet(offset: 'includeNotAccounted', value: false);
        $args->offsetSet(offset: 'includeUnpublished', value: false);
        $context->offsetExists(key: 'disable_acl')->willReturn(false);
        $context->offsetGet(key: 'disable_acl')->willReturn(false);
        $args->offsetSet(offset: 'stepId', value: 'stepWithSecretBallot');
        $args->offsetSet(offset: 'includeSecretBallot', value: false);

        $step->canResolverDisplayBallot(viewer: $viewer)->willReturn(false);
        $globalIdResolver->resolve(uuidOrGlobalId: 'stepWithSecretBallot', userOrAnon: $viewer, context: $context)->willReturn($step);

        $this->__invoke($proposal, $args, $context, $viewer)->shouldReturnEmptyConnection([
            'totalPointsCount' => 0,
        ]);
    }
}
