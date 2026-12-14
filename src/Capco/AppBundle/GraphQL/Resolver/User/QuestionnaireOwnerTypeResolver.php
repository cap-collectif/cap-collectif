<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Capco\UserBundle\Entity\User;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class QuestionnaireOwnerTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke($data): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if (!\in_array(needle: $currentSchemaName, haystack: ['internal', 'dev']) && !$data instanceof Author) {
            throw new UserError(message: 'Could not resolve type of QuestionnaireOwner.');
        }

        if ($data instanceof User) {
            return $this->typeResolver->resolve(alias: 'InternalUser');
        }
        if ($data instanceof Organization) {
            return $this->typeResolver->resolve(alias: 'InternalOrganization');
        }

        throw new UserError(message: 'Could not resolve type of QuestionnaireOwner.');
    }
}
