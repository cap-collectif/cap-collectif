<?php

namespace Capco\AppBundle\GraphQL\Resolver\Debate;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Interfaces\DebateArgumentInterface;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class DebateArgumentVotesResolver implements QueryInterface
{
    final public const ORDER_PUBLISHED_AT = 'PUBLISHED_AT';

    public function __construct(
        private readonly VoteSearch $voteSearch
    ) {}

    public function __invoke(
        DebateArgumentInterface $debateArgument,
        ?Argument $args = null
    ): ConnectionInterface {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }
        $orderBy = self::getOrderBy(args: $args);

        $totalCount = 0;
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $debateArgument,
            &$totalCount,
            $orderBy
        ) {
            $response = $this->voteSearch->searchDebateArgumentVotes(
                debateArgument: $debateArgument,
                limit: $limit,
                orderBy: $orderBy,
                cursor: $cursor
            );
            $totalCount = $response->getTotalCount();

            return $response;
        });

        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    private static function getOrderBy(Argument $args): ?array
    {
        $orderByFields = [
            'PUBLISHED_AT' => 'publishedAt',
        ];
        $orderBy = $args->offsetGet(offset: 'orderBy');
        if ($orderBy) {
            $orderBy['field'] = $orderByFields[$orderBy['field']];
        }

        return $orderBy;
    }
}
