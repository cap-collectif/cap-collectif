<?php

namespace Capco\AppBundle\GraphQL\Resolver\Emailing;

use Capco\AppBundle\Repository\EmailingCampaignRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class EmailingCampaignResolver implements QueryInterface
{
    public function __construct(
        private readonly EmailingCampaignRepository $repository
    ) {}

    public function __invoke(Argument $argument): ConnectionInterface
    {
        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $argument
        ) {
            $results = $this->repository->search(
                offset: $offset,
                limit: $limit,
                status: $argument->offsetGet(offset: 'status'),
                orderByField: $argument->offsetGet(offset: 'orderBy')['field'],
                orderByDirection: $argument->offsetGet(offset: 'orderBy')['direction'],
                search: $argument->offsetGet(offset: 'term')
            );
            $totalCount = \count(value: $results);

            return $results;
        });

        $connection = $paginator->auto(args: $argument, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
