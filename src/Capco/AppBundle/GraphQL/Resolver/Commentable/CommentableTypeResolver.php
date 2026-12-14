<?php

namespace Capco\AppBundle\GraphQL\Resolver\Commentable;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class CommentableTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke($data): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($data instanceof Event) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewEvent');
            }

            return $this->typeResolver->resolve(alias: 'InternalEvent');
        }
        if ($data instanceof Proposal) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProposal');
            }

            return $this->typeResolver->resolve(alias: 'InternalProposal');
        }
        if ($data instanceof Comment) {
            return $this->typeResolver->resolve(alias: 'Comment');
        }
        if ($data instanceof Post) {
            return $this->typeResolver->resolve(alias: 'InternalPost');
        }

        throw new UserError(message: 'Could not resolve type of Commentable.');
    }
}
