<?php

namespace spec\Capco\AppBundle\GraphQL\Resolver\ProposalFormOwner;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\Resolver\ProposalFormOwner\ProposalFormOwnerProposalFormsResolver;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use PhpSpec\ObjectBehavior;

class ProposalFormOwnerProposalFormsResolverSpec extends ObjectBehavior
{
    public function let(ProposalFormRepository $repository): void
    {
        $this->beConstructedWith($repository);
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(ProposalFormOwnerProposalFormsResolver::class);
    }

    public function it_return_owned_proposalForms(
        ProposalFormRepository $repository,
        ProposalForm $proposalForm,
        User $viewer
    ): void {
        $args = new Argument();
        $input = [
            'query' => null,
            'orderBy' => [
                'field' => 'CREATED_AT',
                'direction' => 'DESC',
            ],
            'affiliations' => ['OWNER'],
            'availableOnly' => false,
        ];
        $args->exchangeArray(array: $input);

        $args->offsetSet(offset: 'query', value: $input['query']);
        $args->offsetSet(offset: 'orderBy', value: $input['orderBy']);
        $args->offsetSet(offset: 'affiliations', value: $input['affiliations']);
        $args->offsetSet(offset: 'availableOnly', value: $input['availableOnly']);
        $args->offsetUnset(offset: 'last');
        $args->offsetUnset(offset: 'first');
        $args->offsetUnset(offset: 'after');

        $repository
            ->getAll(
                offset: \Prophecy\Argument::any(),
                limit: \Prophecy\Argument::any(),
                affiliations: $input['affiliations'],
                user: $viewer,
                query: null,
                orderByField: \Prophecy\Argument::any(),
                orderByDirection: \Prophecy\Argument::any(),
                availableOnly: false
            )
            ->willReturn([$proposalForm])
        ;
        $repository->countAll(affiliations: $input['affiliations'], user: $viewer, query: null, availableOnly: false)->willReturn(1);

        $return = $this->__invoke($args, $viewer);
        $return->shouldHaveType(Connection::class);
        $return->shouldReturnConnection();
        $return->getTotalCount()->shouldBe(1);
        $return->getEdges()->shouldHaveCount(1);
    }

    public function it_throws_when_asking_all_proposalForms(User $viewer): void
    {
        $args = new Argument();
        $input = [
            'query' => null,
            'orderBy' => [
                'field' => 'CREATED_AT',
                'direction' => 'DESC',
            ],
            'affiliations' => [],
            'availableOnly' => false,
        ];
        $args->exchangeArray(array: $input);

        $args->offsetSet(offset: 'query', value: $input['query']);
        $args->offsetSet(offset: 'orderBy', value: $input['orderBy']);
        $args->offsetSet(offset: 'affiliations', value: $input['affiliations']);
        $args->offsetSet(offset: 'availableOnly', value: $input['availableOnly']);
        $args->offsetUnset(offset: 'last');
        $args->offsetUnset(offset: 'first');
        $args->offsetUnset(offset: 'after');

        $viewer->isAdmin()->willReturn(false);

        $return = $this->__invoke($args, $viewer);
        $return->shouldHaveType(Connection::class);
        $return->shouldReturnConnection();
        $return->getTotalCount()->shouldBe(0);
        $return->getEdges()->shouldHaveCount(0);
    }

    public function it_return_all_proposalForms_for_admin(
        ProposalFormRepository $repository,
        ProposalForm $proposalForm,
        User $viewer
    ): void {
        $args = new Argument();
        $input = [
            'query' => null,
            'orderBy' => [
                'field' => 'CREATED_AT',
                'direction' => 'DESC',
            ],
            'affiliations' => [],
            'availableOnly' => false,
        ];
        $args->exchangeArray(array: $input);

        $args->offsetSet(offset: 'query', value: $input['query']);
        $args->offsetSet(offset: 'orderBy', value: $input['orderBy']);
        $args->offsetSet(offset: 'affiliations', value: $input['affiliations']);
        $args->offsetSet(offset: 'availableOnly', value: $input['availableOnly']);
        $args->offsetUnset(offset: 'last');
        $args->offsetUnset(offset: 'first');
        $args->offsetUnset(offset: 'after');

        $viewer->isAdmin()->willReturn(true);

        $repository
            ->getAll(
                offset: \Prophecy\Argument::any(),
                limit: \Prophecy\Argument::any(),
                affiliations: $input['affiliations'],
                user: $viewer,
                query: null,
                orderByField: \Prophecy\Argument::any(),
                orderByDirection: \Prophecy\Argument::any(),
                availableOnly: false
            )
            ->willReturn([$proposalForm])
        ;
        $repository->countAll(affiliations: $input['affiliations'], user: $viewer, query: null, availableOnly: false)->willReturn(1);

        $return = $this->__invoke($args, $viewer);
        $return->shouldHaveType(Connection::class);
        $return->shouldReturnConnection();
        $return->getTotalCount()->shouldBe(1);
        $return->getEdges()->shouldHaveCount(1);
    }
}
