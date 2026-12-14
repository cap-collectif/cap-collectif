<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Search\CommentSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserCommentsResolver implements QueryInterface
{
    public function __construct(
        private readonly CommentSearch $commentSearch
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

        $aclDisabled
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');
        $validViewer = $viewer instanceof UserInterface;

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $aclDisabled,
            $user,
            $validViewer,
            $viewer
        ) {
            if ($aclDisabled) {
                return $this->commentSearch->getCommentsByUser(user: $user, limit: $limit, cursor: $cursor);
            }
            if ($validViewer && $user) {
                return $this->commentSearch->getCommentsByAuthorViewerCanSee(
                    author: $user,
                    viewer: $viewer,
                    limit: $limit,
                    cursor: $cursor
                );
            }

            return $this->commentSearch->getPublicCommentsByAuthor(author: $user, limit: $limit, cursor: $cursor);
        });

        return $paginator->auto(args: $args);
    }
}
