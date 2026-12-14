<?php

namespace Capco\AppBundle\GraphQL\Resolver\Contribution;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\GraphQL\Resolver\Reply\ReplyTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Capco\AppBundle\GraphQL\Resolver\Vote\VoteTypeResolver;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class AuthorableTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver,
        private readonly ReplyTypeResolver $replyTypeResolver,
        private readonly VoteTypeResolver $voteTypeResolver
    ) {}

    public function __invoke($data)
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($data instanceof Argument) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewArgument');
            }

            return $this->typeResolver->resolve(alias: 'InternalArgument');
        }
        if ($data instanceof Proposal) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProposal');
            }

            return $this->typeResolver->resolve(alias: 'InternalProposal');
        }
        if ($data instanceof AbstractVote) {
            return $this->voteTypeResolver->__invoke(node: $data);
        }
        if ($data instanceof OpinionVersionVote) {
            return $this->typeResolver->resolve(alias: 'VersionVote');
        }
        if ($data instanceof Source) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewSource');
            }

            return $this->typeResolver->resolve(alias: 'InternalSource');
        }
        if ($data instanceof Reply) {
            return $this->replyTypeResolver->__invoke(reply: $data);
        }
        if ($data instanceof Comment) {
            return $this->typeResolver->resolve(alias: 'Comment');
        }
        if ($data instanceof DebateArgument) {
            return $this->typeResolver->resolve(alias: 'InternalDebateArgument');
        }
        if ($data instanceof Opinion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewOpinion');
            }

            return $this->typeResolver->resolve(alias: 'InternalOpinion');
        }
        if ($data instanceof OpinionVersion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewVersion');
            }

            return $this->typeResolver->resolve(alias: 'InternalVersion');
        }
        if ($data instanceof Event) {
            return $this->typeResolver->resolve(alias: 'InternalEvent');
        }
        if ($data instanceof DebateOpinion) {
            return $this->typeResolver->resolve(alias: 'InternalDebateOpinion');
        }
        if ($data instanceof DebateAnonymousArgument) {
            return $this->typeResolver->resolve(alias: 'InternalDebateAnonymousArgument');
        }

        throw new UserError(message: 'Could not resolve type of Authorable.');
    }
}
