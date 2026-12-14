<?php

namespace Capco\AppBundle\GraphQL\Resolver\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\PostOrderField;
use Capco\AppBundle\Repository\PostRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class OrganizationPostsResolver implements QueryInterface
{
    public function __construct(
        private readonly PostRepository $repository
    ) {}

    public function __invoke(Organization $organization, Argument $argument): ConnectionInterface
    {
        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $organization,
            $argument
        ) {
            $query = $argument->offsetGet(offset: 'query');
            $orderByField = $argument->offsetGet(offset: 'orderBy')['field'] ?? PostOrderField::UPDATED_AT;
            $orderByDirection = $argument->offsetGet(offset: 'orderBy')['direction'] ?? OrderDirection::DESC;
            $hideUnpublishedPosts = $argument->offsetGet(offset: 'hideUnpublishedPosts');

            $options = compact('query', 'orderByField', 'orderByDirection', 'hideUnpublishedPosts');

            $results = $this->repository->getByOwner(
                owner: $organization,
                offset: $offset,
                limit: $limit,
                options: $options
            );
            $totalCount = $this->repository->countByOwner(owner: $organization, options: $options);

            return $results;
        });

        $connection = $paginator->auto(args: $argument, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
