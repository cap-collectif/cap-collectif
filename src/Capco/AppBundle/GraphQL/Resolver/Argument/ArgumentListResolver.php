<?php

namespace Capco\AppBundle\GraphQL\Resolver\Argument;

use Capco\AppBundle\Repository\ArgumentRepository;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ArgumentListResolver implements QueryInterface
{
    public function __construct(
        private readonly ArgumentRepository $repository
    ) {}

    /**
     * @return Connection|Promise
     */
    public function __invoke(Argument $argument)
    {
        $totalCount = 0;
        $paginator = new Paginator(fetcher: function ($first, int $limit) use (
            $argument,
            &$totalCount
        ) {
            $search = $argument->offsetGet(offset: 'term');
            $field = $argument->offsetGet(offset: 'orderBy')['field'];
            $direction = $argument->offsetGet(offset: 'orderBy')['direction'];
            $results = $this->repository->findPaginated(
                search: $search,
                field: $field,
                direction: $direction,
                offset: $first,
                limit: $limit
            );
            $totalCount = $this->repository->getTotalArgumentsBySearchQuery(search: $search);

            return $results;
        });

        $connection = $paginator->auto(args: $argument, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
