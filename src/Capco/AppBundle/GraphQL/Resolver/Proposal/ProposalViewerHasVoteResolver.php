<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerHasVoteDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Psr\Log\LoggerInterface;

class ProposalViewerHasVoteResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private ProposalViewerHasVoteDataLoader $proposalViewerHasVoteDataLoader,
        private LoggerInterface $logger
    ) {}

    public function __invoke(Proposal $proposal, Arg $args, $viewer): Promise
    {
        $user = $this->preventNullableViewer(viewer: $viewer);

        try {
            $stepId = $args->offsetGet(offset: 'step');

            return $this->proposalViewerHasVoteDataLoader->load(
                key: compact('proposal', 'stepId', 'user')
            );
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: $exception->getMessage());
        }
    }
}
