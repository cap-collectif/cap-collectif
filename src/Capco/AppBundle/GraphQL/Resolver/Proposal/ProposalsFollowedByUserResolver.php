<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class ProposalsFollowedByUserResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(User $user, Arg $args): Connection
    {
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($user) {
            try {
                $proposals = $this->proposalRepository
                    ->findFollowingProposalByUser(user: $user, first: $offset, offset: $limit)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find following proposal by user failed');
            }

            return $proposals;
        });

        $totalCount = $this->proposalRepository->countFollowingProposalByUser(user: $user);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
