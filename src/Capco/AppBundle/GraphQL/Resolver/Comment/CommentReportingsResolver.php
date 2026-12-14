<?php

namespace Capco\AppBundle\GraphQL\Resolver\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Repository\ReportingRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class CommentReportingsResolver implements QueryInterface
{
    public function __construct(
        private readonly ReportingRepository $repository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Comment $comment, Argument $arguments): Connection
    {
        try {
            $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                $comment,
                $arguments
            ) {
                $field = $arguments->offsetGet(offset: 'orderBy')['field'];
                $direction = $arguments->offsetGet(offset: 'orderBy')['direction'];

                return $this->repository
                    ->getByComment(comment: $comment, offset: $offset, limit: $limit, field: $field, direction: $direction)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            });

            $totalCount = $this->repository->countForComment(comment: $comment);

            return $paginator->auto(args: $arguments, total: $totalCount);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Could not find proposals for selection step');
        }
    }
}
