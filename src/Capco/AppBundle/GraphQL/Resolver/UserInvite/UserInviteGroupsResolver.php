<?php

namespace Capco\AppBundle\GraphQL\Resolver\UserInvite;

use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Repository\GroupRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class UserInviteGroupsResolver implements QueryInterface
{
    public function __construct(
        private readonly GroupRepository $groupRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(UserInvite $userInvite): ConnectionInterface
    {
        $totalCount = $userInvite->getGroups()->count();

        $args = new Argument(rawArguments: [
            'first' => $totalCount,
        ]);

        $paginator = new Paginator(fetcher: function () use ($userInvite) {
            try {
                $arguments = $userInvite
                    ->getGroups()
                    ->map(func: fn ($group) => $group)
                    ->toArray()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \Error(message: 'Error during fetching groups of ' . $userInvite->getEmail());
            }

            return $arguments;
        });

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
