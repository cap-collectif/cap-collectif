<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\GraphQL\Resolver\Debate\DebateArgumentsResolver;
use Capco\AppBundle\Search\DebateSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class UserDebateArgumentsResolver implements QueryInterface
{
    public function __construct(
        private readonly DebateSearch $debateSearch
    ) {}

    public function __invoke(?User $viewer, User $user, ?Argument $args = null): ConnectionInterface
    {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        $orderBy = DebateArgumentsResolver::getOrderBy(args: $args);

        $totalCount = 0;
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $user,
            $orderBy,
            &$totalCount
        ) {
            $response = $this->debateSearch->searchUserArguments(user: $user, limit: $limit, orderBy: $orderBy, cursor: $cursor);
            $totalCount = $response->getTotalCount();

            return $response;
        });

        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    private static function canViewerSeeUnpublished(User $user, ?User $viewer): bool
    {
        return $viewer && ($viewer->isAdmin() || $viewer === $user);
    }
}
