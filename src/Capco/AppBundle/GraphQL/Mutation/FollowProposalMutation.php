<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerFollowingConfigurationDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerIsFollowingDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

class FollowProposalMutation implements MutationInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FollowerRepository $followerRepository,
        private readonly ProposalViewerIsFollowingDataLoader $viewerFollowDataLoader,
        private readonly ProposalViewerFollowingConfigurationDataLoader $viewerFollowingConfigDataLoader,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws UserError
     */
    public function __invoke(string $proposalId, string $notifiedOf, User $user): array
    {
        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);

        if (!$proposal) {
            throw new UserError(message: 'Cant find the proposal');
        }

        $follower = new Follower();
        $follower->setUser(user: $user);
        $follower->setProposal(proposal: $proposal);
        $follower->setNotifiedOf(notifiedOf: $notifiedOf);

        $this->em->flush();

        $totalCount = $this->followerRepository->countFollowersOfProposal(proposal: $proposal);

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $user);
        $this->viewerFollowDataLoader->invalidate(proposal: $proposal);
        $this->viewerFollowingConfigDataLoader->invalidate(proposal: $proposal);

        return ['proposal' => $proposal, 'follower' => $user, 'followerEdge' => $edge];
    }
}
