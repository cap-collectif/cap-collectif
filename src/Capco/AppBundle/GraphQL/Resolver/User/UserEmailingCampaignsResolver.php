<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Repository\EmailingCampaignRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class UserEmailingCampaignsResolver implements QueryInterface
{
    public function __construct(
        private readonly EmailingCampaignRepository $repository
    ) {}

    public function __invoke(User $viewer, Argument $argument): ConnectionInterface
    {
        self::checkAffiliation(viewer: $viewer, args: $argument);

        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $viewer,
            $argument
        ) {
            $results = $this->repository->search(
                offset: $offset,
                limit: $limit,
                status: $argument->offsetGet(offset: 'status'),
                orderByField: $argument->offsetGet(offset: 'orderBy')['field'],
                orderByDirection: $argument->offsetGet(offset: 'orderBy')['direction'],
                search: $argument->offsetGet(offset: 'term'),
                affiliations: $argument->offsetGet(offset: 'affiliations') ?? [],
                user: $viewer
            );
            $totalCount = \count(value: $results);

            return $results;
        });

        $connection = $paginator->auto(args: $argument, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    private function checkAffiliation(User $viewer, Argument $args): void
    {
        if (!$viewer->isAdmin() && !$args->offsetGet(offset: 'affiliations')) {
            throw new UserError(message: 'cannot request without affiliation');
        }
    }
}
