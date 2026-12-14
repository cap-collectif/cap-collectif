<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Search\VoteSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly VoteSearch $voteSearch
    ) {}

    public function __invoke(
        $viewer,
        User $user,
        ?Argument $args = null,
        ?\ArrayObject $context = null
    ): ConnectionInterface {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        $onlyAccounted = true === $args->offsetGet(offset: 'onlyAccounted');
        $contribuableId = $args->offsetGet(offset: 'contribuableId');
        $aclDisabled
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');
        $validViewer = $viewer instanceof UserInterface;

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $contribuableId,
            $aclDisabled,
            $user,
            $onlyAccounted,
            $validViewer,
            $viewer
        ) {
            if ($aclDisabled) {
                return $this->voteSearch->getVotesByUser(user: $user, limit: $limit, cursor: $cursor, onlyAccounted: $onlyAccounted);
            }
            if ($validViewer && $viewer) {
                return $this->voteSearch->getVotesByAuthorViewerCanSee(
                    author: $user,
                    viewer: $viewer,
                    contribuableId: $contribuableId,
                    limit: $limit,
                    cursor: $cursor,
                    onlyAccounted: $onlyAccounted
                );
            }

            return $this->voteSearch->getPublicVotesByAuthor(
                author: $user,
                limit: $limit,
                cursor: $cursor,
                onlyAccounted: $onlyAccounted
            );
        });

        return $paginator->auto(args: $args);
    }

    /**
     * A small function just for twig.
     * Do not use it.
     */
    public function getAccountedVotes(mixed $viewer, User $user)
    {
        return $this->__invoke(
            viewer: $viewer,
            user: $user,
            args: new Argument(rawArguments: ['first' => 0, 'onlyAccounted' => true])
        );
    }
}
