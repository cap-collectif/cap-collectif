<?php

namespace Capco\AppBundle\GraphQL\Resolver\Debate;

use Capco\AppBundle\Repository\DebateVoteRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class AuthorVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly DebateVoteRepository $repository
    ) {}

    public function __invoke(User $author, ?Argument $args = null): ConnectionInterface
    {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($author) {
            if (0 === $offset && 0 === $limit) {
                return [];
            }

            return $this->repository
                ->getPublishedByAuthor(author: $author, limit: $limit, offset: $offset)
                ->getIterator()
                ->getArrayCopy()
            ;
        });
        $totalCount = $this->repository->countPublishedByAuthor(author: $author);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
