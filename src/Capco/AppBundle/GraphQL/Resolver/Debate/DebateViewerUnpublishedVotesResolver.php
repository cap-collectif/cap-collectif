<?php

namespace Capco\AppBundle\GraphQL\Resolver\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\DebateVoteRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class DebateViewerUnpublishedVotesResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly DebateVoteRepository $repository
    ) {}

    public function __invoke(Debate $debate, Argument $args, $viewer): ConnectionInterface
    {
        $user = $this->preventNullableViewer(viewer: $viewer);

        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($debate, $user) {
            if (0 === $offset && 0 === $limit) {
                return [];
            }

            return $this->repository
                ->getUnpublishedByDebateAndUser(debate: $debate, user: $user, limit: $limit, offset: $offset)
                ->getIterator()
                ->getArrayCopy()
            ;
        });
        $totalCount = $this->repository->countUnpublishedByDebateAndUser(debate: $debate, user: $user);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
