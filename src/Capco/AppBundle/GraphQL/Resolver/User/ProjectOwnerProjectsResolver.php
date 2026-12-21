<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\ProjectOrderField;
use Capco\AppBundle\Search\ProjectSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ProjectOwnerProjectsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProjectSearch $projectSearch
    ) {}

    public function __invoke(User $user, ?Argument $args = null): ConnectionInterface
    {
        if (!$args) {
            $args = new Argument(rawArguments: [
                'first' => 0,
                'affiliations' => ['AUTHOR'],
            ]);
        }

        $affiliations = $args['affiliations'];
        $query = $args->offsetGet(offset: 'query');
        $searchFields = $args->offsetGet(offset: 'searchFields') ?? [];

        $orderByField = $args->offsetGet(offset: 'orderBy')['field'] ?? ProjectOrderField::PUBLISHED_AT;
        $orderByDirection = $args->offsetGet(offset: 'orderBy')['direction'] ?? OrderDirection::DESC;

        $filters = $this->getFilters(args: $args);
        $orderBy = ['field' => $orderByField, 'direction' => $orderByDirection];

        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            $affiliations,
            $query,
            $orderBy,
            $filters,
            $user,
            &$totalCount,
            $searchFields
        ) {
            $response = $this->projectSearch->searchProjects(
                offset: $offset,
                limit: $limit,
                orderBy: $orderBy,
                term: $query,
                providedFilters: $filters,
                affiliations: $affiliations,
                user: $user,
                searchFields: $searchFields
            );
            $totalCount = $response['count'];

            return $response['projects'];
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    /**
     * @return array<string, mixed>
     */
    private function getFilters(Argument $args): array
    {
        $filters = [];
        if ($args->offsetExists(offset: 'status') && '' !== $args['status']) {
            $filters['projectStatus'] = $args->offsetGet(offset: 'status');
        }

        return $filters;
    }
}
