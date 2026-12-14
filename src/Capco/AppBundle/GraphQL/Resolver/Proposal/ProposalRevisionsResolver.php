<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Repository\ProposalRevisionRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class ProposalRevisionsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalRevisionRepository $proposalRevisionRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Proposal $proposal, Argument $args): ConnectionInterface
    {
        try {
            $totalCount = 0;
            $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                $proposal,
                $args,
                &$totalCount
            ) {
                $state = null;
                $expiresAt = null;
                $state = $args->offsetExists(offset: 'state') ? $args->offsetGet(offset: 'state') : null;
                $proposalRevisions = null;
                if (!$state) {
                    $totalCount = $this->proposalRevisionRepository->countByProposal(proposal: $proposal);
                    if (0 === $offset && 0 === $limit) {
                        return [];
                    }

                    return $this->proposalRevisionRepository
                        ->getRevisionsByProposalPaginated(proposal: $proposal, offset: $offset, limit: $limit)
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                }

                if (ProposalRevisionStateType::PENDING === $state) {
                    $totalCount = $this->proposalRevisionRepository->countForProposalWithRevisionsInPendingNotExpired(
                        proposal: $proposal
                    );
                    if (0 === $offset && 0 === $limit) {
                        return [];
                    }

                    return $this->proposalRevisionRepository
                        ->findRevisionsPaginatedInPendingNotExpired(proposal: $proposal, offset: $offset, limit: $limit)
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                }
                if (ProposalRevisionStateType::EXPIRED === $state) {
                    $state = ProposalRevisionStateType::PENDING;
                    $expiresAt = new \DateTime(datetime: 'now');
                }
                $totalCount = $this->proposalRevisionRepository->countForProposalByStateAndExpireBefore(
                    proposal: $proposal,
                    state: $state,
                    expiresBefore: $expiresAt
                );
                if (0 === $offset && 0 === $limit) {
                    return [];
                }

                $proposalRevisions = $this->proposalRevisionRepository->findByStateAndExpireBefore(
                    proposal: $proposal,
                    state: $state,
                    expiresBefore: $expiresAt,
                    offset: $offset,
                    limit: $limit
                );

                return $proposalRevisions->getIterator()->getArrayCopy();
            });

            $connection = $paginator->auto(args: $args, total: $totalCount);
            $connection->setTotalCount(totalCount: $totalCount);

            return $connection;
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Could not find proposal');
        }
    }
}
