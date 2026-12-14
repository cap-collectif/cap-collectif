<?php

namespace Capco\AppBundle\GraphQL\Resolver\Emailing;

use Capco\AppBundle\Repository\MailingListRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class MailingListResolver implements QueryInterface
{
    public function __construct(
        private readonly MailingListRepository $repository
    ) {}

    public function __invoke(Argument $argument)
    {
        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $argument
        ) {
            $results = $this->repository->findPaginated(
                limit: $limit,
                offset: $offset,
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
