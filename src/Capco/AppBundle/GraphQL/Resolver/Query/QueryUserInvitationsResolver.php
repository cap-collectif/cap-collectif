<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\UserInviteRepository;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class QueryUserInvitationsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly UserInviteRepository $repository
    ) {}

    public function __invoke(Argument $args, ResolveInfo $info): ConnectionInterface
    {
        $this->protectArguments(args: $args);
        $fields = $info->getFieldSelection();
        // If the only field requested is totalCount we set the arg 'first' to 0 to retrieve all invitations.
        if (\array_key_exists(key: 'totalCount', array: $fields) && 1 === \count(value: $fields)) {
            $args->offsetSet(offset: 'first', value: 0);
        }

        return $this->getConnection(args: $args);
    }

    public function getConnection(Argument $args): ConnectionInterface
    {
        $totalCount = 0;
        $term = $args->offsetGet(offset: 'term');
        $status = $args->offsetGet(offset: 'status');

        if (0 === $args->offsetGet(offset: 'first')) {
            $totalCount = $this->repository->getInvitationsCount(status: $status)[0][1] ?? 0;
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => []);

            $connection = $paginator->auto(args: $args, total: $totalCount);
            $connection->setTotalCount(totalCount: $totalCount);

            return $connection;
        }

        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
            &$totalCount,
            $term,
            $status
        ) {
            $results = $this->repository->findPaginated(limit: $limit, offset: $offset, term: $term, status: $status);
            $totalCount = \count(value: $results);

            return $results;
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
