<?php

namespace Capco\AppBundle\GraphQL\Resolver\ProposalFormOwner;

use Capco\AppBundle\Enum\ProposalFormOrderField;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ProposalFormOwnerProposalFormsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalFormRepository $repository
    ) {}

    public function __invoke(Argument $args, User $viewer): ConnectionInterface
    {
        $query = $args->offsetGet(offset: 'query');
        $orderByField = ProposalFormOrderField::SORT_FIELD[$args->offsetGet(offset: 'orderBy')['field']];
        $orderByDirection = $args->offsetGet(offset: 'orderBy')['direction'];
        $affiliations = $args->offsetGet(offset: 'affiliations') ?? [];
        $availableOnly = $args->offsetGet(offset: 'availableOnly');

        if (!$affiliations && !$viewer->isAdmin()) {
            $connection = new Connection(edges: []);
            $connection->setTotalCount(totalCount: 0);

            return $connection;
        }

        $paginator = new Paginator(fetcher: fn (int $offset, ?int $limit) => $this->repository->getAll(
            offset: $offset,
            limit: $limit,
            affiliations: $affiliations,
            user: $viewer,
            query: $query,
            orderByField: $orderByField,
            orderByDirection: $orderByDirection,
            availableOnly: $availableOnly
        ));

        $totalCount = $this->repository->countAll(affiliations: $affiliations, user: $viewer, query: $query, availableOnly: $availableOnly);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
