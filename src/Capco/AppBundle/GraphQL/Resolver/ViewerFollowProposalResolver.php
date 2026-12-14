<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerIsFollowingDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Psr\Log\LoggerInterface;

class ViewerFollowProposalResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ProposalViewerIsFollowingDataLoader $proposalviewerFollowDataLoader
    ) {}

    public function __invoke(Proposal $proposal, $viewer): Promise
    {
        $viewer = $this->preventNullableViewer(viewer: $viewer);

        try {
            return $this->proposalviewerFollowDataLoader->load(key: compact('proposal', 'viewer'));
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Find following proposal by user failed');
        }
    }
}
