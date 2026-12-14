<?php

namespace Capco\AppBundle\GraphQL\Resolver\Argumentable;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Model\Argumentable;
use Capco\AppBundle\Search\ArgumentSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ArgumentableArgumentsResolver implements QueryInterface
{
    public function __construct(
        private readonly ArgumentSearch $argumentSearch
    ) {}

    public function __invoke(Argumentable $argumentable, Argument $args): ConnectionInterface
    {
        $filters = self::getFilters(args: $args);
        $orderBy = self::getOrderBy(args: $args);

        $totalCount = 0;
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $argumentable,
            $filters,
            $orderBy,
            &$totalCount
        ) {
            $response = $this->argumentSearch->searchArguments(
                argumentable: $argumentable,
                limit: $limit,
                orderBy: $orderBy,
                filters: $filters,
                cursor: $cursor
            );
            $totalCount = $response->getTotalCount();

            return $response;
        });

        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    public static function getFilters(Argument $args): array
    {
        $filters = [];
        if ($args->offsetExists(offset: 'type')) {
            $filters['voteType'] = $args->offsetGet(offset: 'type');
        }

        $filters['isTrashed'] = false;
        if ($args->offsetExists(offset: 'includeTrashed') && $args->offsetGet(offset: 'includeTrashed')) {
            $filters['isTrashed'] = null;
        }

        return $filters;
    }

    public static function getOrderBy(Argument $args): ?array
    {
        $orderBy = $args->offsetGet(offset: 'orderBy');
        if (null === $orderBy) {
            $orderBy = [
                'field' => 'PUBLISHED_AT',
                'direction' => 'DESC',
            ];
        }

        $orderByFields = [
            'PUBLISHED_AT' => 'publishedAt',
            'VOTES' => 'votesCount',
        ];
        $orderBy['field'] = $orderByFields[$orderBy['field']];

        return $orderBy;
    }
}
