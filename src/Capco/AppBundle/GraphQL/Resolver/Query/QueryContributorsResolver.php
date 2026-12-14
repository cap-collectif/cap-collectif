<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Search\UserSearch;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class QueryContributorsResolver implements QueryInterface
{
    public $useElasticsearch = true;

    public function __construct(
        private readonly UserSearch $userSearch,
    ) {}

    public function __invoke(?Arg $args = null): ConnectionInterface
    {
        $totalCount = 0;
        if (!$args) {
            $args = new Arg(rawArguments: ['first' => 0]);
        }

        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (&$totalCount) {
            $value = $this->userSearch->getAllContributors(offset: $offset, limit: $limit);
            $totalCount = (int) $value['totalCount'];

            return $value['results'];
        });

        // TODO: This resolver uses the old ES pagination method
        // Please use the Elasticsearch Paginator and implement cursor management in the getAllContributors function.

        $connection = $paginator->auto(args: $args, total: $totalCount);

        $connection->setTotalCount(totalCount: $totalCount);
        $connection->{'anonymousCount'} = 0;

        return $connection;
    }
}
