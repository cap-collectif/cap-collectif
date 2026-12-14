<?php

namespace Capco\AppBundle\GraphQL\Resolver\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Repository\EmailingCampaignRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class OrganizationEmailingCampaignsResolver implements QueryInterface
{
    public function __construct(
        private readonly EmailingCampaignRepository $repository
    ) {}

    public function __invoke(Organization $organization, Argument $argument): ConnectionInterface
    {
        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $organization,
            $argument
        ) {
            $status = $argument->offsetGet(offset: 'status');
            $results = $this->repository->findByOwner(
                owner: $organization,
                offset: $offset,
                limit: $limit,
                status: $status,
                orderByField: $argument->offsetGet(offset: 'orderBy')['field'],
                orderByDirection: $argument->offsetGet(offset: 'orderBy')['direction'],
                search: $argument->offsetGet(offset: 'term')
            );
            $totalCount = $this->repository->countByOwner(owner: $organization, status: $status);

            return $results;
        });

        $connection = $paginator->auto(args: $argument, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
