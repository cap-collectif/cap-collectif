<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerFollowingConfigurationDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalViewerIsFollowingDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UnfollowProposalMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FollowerRepository $followerRepository,
        private readonly ProposalViewerIsFollowingDataLoader $viewerFollowDataLoader,
        private readonly ProposalViewerFollowingConfigurationDataLoader $viewerFollowingConfigDataLoader,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $user): array
    {
        $this->formatInput(input: $args);
        $proposal = '';
        if (isset($args['proposalId'])) {
            /** @var Proposal $proposal */
            $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $args['proposalId'], userOrAnon: $user);
            $this->unfollowAProposal(proposal: $proposal, user: $user);
        }

        if (isset($args['idsProposal'])) {
            foreach ($args['idsProposal'] as $proposalId) {
                /** @var Proposal $proposal */
                $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);
                $this->unfollowAProposal(proposal: $proposal, user: $user);
            }
        }

        $this->em->flush();

        $unfollowerId = GlobalId::toGlobalId(type: 'User', id: $user->getId());

        return ['proposal' => $proposal, 'unfollowerId' => $unfollowerId];
    }

    protected function unfollowAProposal(Proposal $proposal, User $user): void
    {
        $follower = $this->followerRepository->findOneBy(criteria: [
            'user' => $user,
            'proposal' => $proposal,
        ]);

        if (!$follower instanceof Follower) {
            throw new UserError(message: 'Cant find the follower');
        }

        $this->em->remove($follower);

        $this->viewerFollowDataLoader->invalidate(proposal: $proposal);
        $this->viewerFollowingConfigDataLoader->invalidate(proposal: $proposal);
    }
}
