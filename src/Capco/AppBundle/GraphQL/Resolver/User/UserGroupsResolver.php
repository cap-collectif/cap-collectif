<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Repository\GroupRepository;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\UserBundle\Entity\User;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class UserGroupsResolver implements QueryInterface
{
    public function __construct(
        protected UserGroupRepository $userGroupRepo,
        protected GroupRepository $groupRepo
    ) {}

    public function __invoke(User $user, ?Argument $args = null): Connection|int|Promise
    {
        $paginator = new Paginator(fetcher: fn () => $this->groupRepo->getGroupsByUser(user: $user));

        $totalCount = $this->userGroupRepo->countAllByUser(user: $user);

        if (!$args) {
            return $totalCount;
        }

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
