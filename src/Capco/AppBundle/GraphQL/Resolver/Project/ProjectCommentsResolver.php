<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Repository\ProposalCommentRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class ProjectCommentsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalCommentRepository $proposalCommentRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Project $project, Argument $args): Connection
    {
        $totalCount = 0;
        $onlyTrashed = $args->offsetGet(offset: 'onlyTrashed');
        $orderBy = $args->offsetGet(offset: 'orderBy');

        try {
            $paginator = new Paginator(fetcher: function (?int $offset, ?int $limit) use (
                $project,
                $onlyTrashed,
                $orderBy
            ) {
                if (0 === $offset && 0 === $limit) {
                    return [];
                }

                return $this->proposalCommentRepository
                    ->getByProject(
                        project: $project,
                        first: $offset,
                        offset: $limit,
                        onlyTrashed: $onlyTrashed,
                        field: $orderBy['field'],
                        direction: $orderBy['direction']
                    )
                    ->getIterator()
                    ->getArrayCopy()
                ;
            });

            $totalCount = $this->proposalCommentRepository->countByProject(project: $project, onlyTrashed: $onlyTrashed);

            return $paginator->auto(args: $args, total: $totalCount);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Could not find comments');
        }
    }
}
