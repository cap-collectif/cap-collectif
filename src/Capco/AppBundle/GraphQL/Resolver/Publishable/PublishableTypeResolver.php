<?php

namespace Capco\AppBundle\GraphQL\Resolver\Publishable;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Capco\AppBundle\Model\Publishable;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class PublishableTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(Publishable $node): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($node instanceof Opinion) {
            return $this->typeResolver->resolve(alias: 'Opinion');
        }
        if ($node instanceof Proposal) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProposal');
            }

            return $this->typeResolver->resolve(alias: 'InternalProposal');
        }

        if ($node instanceof OpinionVersion) {
            return $this->typeResolver->resolve(alias: 'Version');
        }
        if ($node instanceof Argument) {
            return $this->typeResolver->resolve(alias: 'Argument');
        }
        if ($node instanceof Source) {
            return $this->typeResolver->resolve(alias: 'Source');
        }
        if ($node instanceof Comment) {
            return $this->typeResolver->resolve(alias: 'Comment');
        }

        throw new UserError(message: 'Could not resolve type of Publishable.');
    }
}
