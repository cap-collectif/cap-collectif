<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Repository\MailingListRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class UserMailingListsResolver implements QueryInterface
{
    public function __construct(
        private readonly MailingListRepository $repository
    ) {}

    public function __invoke(User $user, ?Argument $args = null): ConnectionInterface
    {
        self::checkAffiliation(viewer: $user, args: $args);

        $totalCount = 0;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $user,
            $args
        ) {
            $results = $this->repository->findPaginated(
                limit: $limit,
                offset: $offset,
                search: $args->offsetGet(offset: 'term'),
                affiliations: $args->offsetGet(offset: 'affiliations') ?? [],
                user: $user
            );
            $totalCount = \count(value: $results);

            return $results;
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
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
