<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Enum\ContributorOrderField;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionBuilder;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ContributorsResolver implements QueryInterface
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function __invoke(Argument $argument): ConnectionInterface
    {
        $order = $argument->offsetGet(offset: 'orderBy');
        $field = ContributorOrderField::LAST_LOGIN === ($order['field'] ?? null) ? 'last_login' : null;
        $users = $this->userRepository->getContributorsWithRole(
            roles: $argument->offsetGet(offset: 'roles'),
            direction: $order['direction'] ?? 'DESC',
            field: $field,
            search: $argument->offsetGet(offset: 'search'),
        );

        $connection = (new ConnectionBuilder())->connectionFromArray(data: $users, args: $argument);
        $connection->setTotalCount(totalCount: \count(value: $users));

        return $connection;
    }
}
