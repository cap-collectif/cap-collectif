<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

final class UpdateFollowProposalMutation implements MutationInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FollowerRepository $followerRepository,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array{proposal: Proposal, follower: Follower, followerEdge: Edge}
     */
    public function __invoke(string $proposalId, string $notifiedOf, User $user): array
    {
        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);

        if (!$proposal) {
            throw new UserError(message: 'Can\'t find the proposal');
        }
        if (!$user instanceof User) {
            throw new UserError(message: 'User is different than user follower');
        }

        /** @var Follower $follower */
        $follower = $this->followerRepository->findOneBy(criteria: [
            'user' => $user,
            'proposal' => $proposal,
        ]);

        if (!$follower) {
            throw new UserError(message: 'Can\'t find the follower');
        }

        if ($notifiedOf) {
            $follower->setNotifiedOf(notifiedOf: $notifiedOf);
            $this->em->flush();
        }

        $totalCount = $this->followerRepository->countFollowersOfProposal(proposal: $proposal);

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $user);

        return ['proposal' => $proposal, 'follower' => $follower, 'followerEdge' => $edge];
    }
}
