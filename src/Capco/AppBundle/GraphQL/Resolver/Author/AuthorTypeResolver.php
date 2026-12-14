<?php

namespace Capco\AppBundle\GraphQL\Resolver\Author;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class AuthorTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke($node)
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($node instanceof Organization) {
            return $this->typeResolver->resolve(alias: 'InternalOrganization');
        }
        if ($node instanceof Participant) {
            return $this->typeResolver->resolve(alias: 'InternalParticipant');
        }
        if ($node instanceof User) {
            if ('public' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PublicUser');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewUser');
            }

            return $this->typeResolver->resolve(alias: 'InternalUser');
        }

        throw new UserError(message: 'Could not resolve type of Author.');
    }
}
