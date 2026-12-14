<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class ProposalFollowersResolver implements QueryInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Proposal $proposal, Arg $args): Connection
    {
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($proposal) {
            try {
                $users = $this->userRepository
                    ->findUsersFollowingAProposal(proposal: $proposal, first: $offset, offset: $limit)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find following proposal by user failed');
            }

            return $users;
        });

        $totalCount = $this->userRepository->countFollowerForProposal(proposal: $proposal);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
