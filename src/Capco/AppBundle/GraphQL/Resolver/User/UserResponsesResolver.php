<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResponsesResolverTrait;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class UserResponsesResolver implements QueryInterface
{
    use ResponsesResolverTrait;

    public function __construct(
        private readonly ConnectionBuilderInterface $builder
    ) {}

    public function __invoke(User $user, $viewer, \ArrayObject $context)
    {
        return $this->builder->connectionFromArray(
            array: $this->filterVisibleResponses(
                responses: $user->getResponses(),
                author: $user,
                viewer: $viewer,
                context: $context
            )->toArray()
        );
    }
}
