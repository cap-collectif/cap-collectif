<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ProjectsMediatorResolver implements QueryInterface
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
        private readonly ConnectionBuilderInterface $connectionBuilder
    ) {}

    public function __invoke(User $user, Argument $args): ConnectionInterface
    {
        $projects = $this->projectRepository->findMediatorProjectsByUser(user: $user);

        $connection = $this->connectionBuilder->connectionFromArray(array: $projects, args: $args);
        $connection->setTotalCount(totalCount: \count(value: $projects));

        return $connection;
    }
}
