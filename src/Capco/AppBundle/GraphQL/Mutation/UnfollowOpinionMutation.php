<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\OpinionContributionInterface;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\ProjectOpinionSubscriptionGuard;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UnfollowOpinionMutation implements MutationInterface
{
    use MutationTrait;
    use ProjectOpinionSubscriptionGuard;

    public function __construct(
        private EntityManagerInterface $em,
        private OpinionRepository $opinionRepository,
        private OpinionVersionRepository $versionRepository,
        private FollowerRepository $followerRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $user): array
    {
        $this->formatInput(input: $args);
        $opinion = null;
        $version = null;
        if (isset($args['opinionId']) && !empty($args['opinionId'])) {
            $opinionId = GlobalId::fromGlobalId(globalId: $args['opinionId'])['id'];
            if ($opinion = $this->opinionRepository->find(id: $opinionId)) {
                $this->unfollow(opinion: $opinion, user: $user);
            } elseif ($version = $this->versionRepository->find(id: $opinionId)) {
                $this->unfollow(opinion: $version, user: $user);
            } else {
                throw new UserError(message: 'Can\'t find the opinion or version.');
            }
        }

        // This is used in the edition page profile to unfollow all the opinions.
        if (isset($args['idsOpinion']) && !empty($args['idsOpinion'])) {
            $globalIdsOpinion = [];
            foreach ($args['idsOpinion'] as $idOpinion) {
                $globalIdsOpinion[] = GlobalId::fromGlobalId(globalId: $idOpinion)['id'];
            }
            $opinions = $this->opinionRepository->findBy(criteria: ['id' => $globalIdsOpinion]);
            $versions = $this->versionRepository->findBy(criteria: ['id' => $globalIdsOpinion]);
            $allOpinions = array_merge($opinions, $versions);
            foreach ($allOpinions as $opinion) {
                $this->unfollow(opinion: $opinion, user: $user);
            }
        }

        $this->em->flush();

        return [
            'opinion' => $opinion ?: $version,
            'unfollowerId' => GlobalId::toGlobalId(type: 'User', id: $user->getId()),
        ];
    }

    protected function unfollow(OpinionContributionInterface $opinion, User $user): void
    {
        $follower = null;
        if ($opinion instanceof Opinion) {
            /** @var Follower $follower */
            $follower = $this->followerRepository->findOneBy(criteria: [
                'user' => $user,
                'opinion' => $opinion,
            ]);
            if (!$follower) {
                throw new UserError(message: 'Can\'t find the opinion.');
            }
            if (!$this->canBeFollowed(opinion: $opinion)) {
                throw new UserError(message: 'Can\'t unsubscribe from this opinion.');
            }
        }

        if ($opinion instanceof OpinionVersion) {
            /** @var Follower $follower */
            $follower = $this->followerRepository->findOneBy(criteria: [
                'user' => $user,
                'opinionVersion' => $opinion,
            ]);
            if (!$follower) {
                throw new UserError(message: 'Can\'t find the version.');
            }

            if (!$this->versionCanBeFollowed(opinionVersion: $opinion)) {
                throw new UserError(message: 'Can\'t unsubscribe from this version.');
            }
        }

        $this->em->remove($follower);
    }
}
