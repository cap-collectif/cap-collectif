<?php

namespace Capco\AppBundle\GraphQL\Mutation\Dev;

use Capco\AppBundle\GraphQL\Resolver\Dev\AbstractFakeResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class ExampleFakeMutation extends AbstractFakeResolver implements MutationInterface
{
    use MutationTrait;

    public function __invoke(Argument $arg): User
    {
        $this->formatInput(input: $arg);

        return $this->getFromClass(class: User::class, limit: 10)[0];
    }
}
