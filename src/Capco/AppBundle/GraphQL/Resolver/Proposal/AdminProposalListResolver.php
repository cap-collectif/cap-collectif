<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\GraphQL\ExtraFieldsConnection;
use Capco\AppBundle\Repository\ProposalRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class AdminProposalListResolver implements QueryInterface
{
    private const SOFT_DELETED_FILTER = 'softdeleted';

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    public function __invoke(Argument $args): Connection
    {
        $search = $args['search'] ?? null;

        // Admins also see the deleted proposals
        $filters = $this->entityManager->getFilters();
        $isSoftDeletedFilterEnabled = $filters->isEnabled(name: self::SOFT_DELETED_FILTER);
        if ($isSoftDeletedFilterEnabled) {
            $filters->disable(name: self::SOFT_DELETED_FILTER);
        }

        try {
            $paginator = new Paginator(
                fetcher: fn (?int $offset = null, ?int $limit = null) => $this->proposalRepository->getAdminPaginated(
                    search: $search,
                    offset: $offset,
                    limit: $limit
                )
            );
            $connection = $paginator->auto(args: $args, total: $this->proposalRepository->countAdminPaginated(search: $search));
        } finally {
            if ($isSoftDeletedFilterEnabled) {
                $filters->enable(name: self::SOFT_DELETED_FILTER);
            }
        }

        if (!$connection instanceof Connection) {
            throw new \RuntimeException(message: 'Unexpected Promise result while resolving proposals.');
        }

        // ProposalConnection declares a non-nullable fusionCount, irrelevant for this list
        $proposalConnection = new ExtraFieldsConnection(pageInfo: $connection->getPageInfo());
        $proposalConnection->setEdges(edges: $connection->getEdges());
        $proposalConnection->setTotalCount(totalCount: $connection->getTotalCount());

        return $proposalConnection;
    }
}
