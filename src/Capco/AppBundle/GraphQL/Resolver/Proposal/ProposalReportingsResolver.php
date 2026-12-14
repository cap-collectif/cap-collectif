<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Repository\ReportingRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class ProposalReportingsResolver implements QueryInterface
{
    public function __construct(
        private readonly ReportingRepository $repository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Proposal $proposal, Argument $arguments): Connection
    {
        try {
            $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                $proposal,
                $arguments
            ) {
                $field = $arguments->offsetGet(offset: 'orderBy')['field'];
                $direction = $arguments->offsetGet(offset: 'orderBy')['direction'];

                return $this->repository
                    ->getByProposal(proposal: $proposal, offset: $offset, limit: $limit, field: $field, direction: $direction)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            });

            $totalCount = $this->repository->countForProposal(proposal: $proposal);

            return $paginator->auto(args: $arguments, total: $totalCount);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Could not find proposals for selection step');
        }
    }
}
