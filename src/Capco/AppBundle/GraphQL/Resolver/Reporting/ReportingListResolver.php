<?php

namespace Capco\AppBundle\GraphQL\Resolver\Reporting;

use Capco\AppBundle\Repository\ReportingRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ReportingListResolver implements QueryInterface
{
    public function __construct(
        private readonly ReportingRepository $reportingRepository
    ) {}

    public function __invoke(Argument $args): Connection
    {
        $totalCount = $this->reportingRepository->count(criteria: []);
        $paginator = new Paginator(
            fetcher: fn (int $offset, int $limit) => $this->reportingRepository->getRecentPaginated(offset: $offset, limit: $limit)
        );

        $connection = $paginator->auto(args: $args, total: $totalCount);
        if (!$connection instanceof Connection) {
            throw new \RuntimeException(message: 'Unexpected Promise result while resolving reportings.');
        }
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
