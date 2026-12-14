<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ContributorTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(ContributorInterface $node): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($node instanceof User) {
            if (\in_array(needle: $currentSchemaName, haystack: ['internal', 'dev'])) {
                return $this->typeResolver->resolve(alias: 'InternalUser');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewUser');
            }
        }

        if ($node instanceof Participant) {
            return $this->typeResolver->resolve(alias: 'InternalParticipant');
        }

        throw new UserError(message: 'Could not resolve type of Contributor.');
    }
}
