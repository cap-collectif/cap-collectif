<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Traits\ProjectOpinionSubscriptionGuard;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

class FollowOpinionMutation implements MutationInterface
{
    use ProjectOpinionSubscriptionGuard;
    private $opinionRepository;
    private $opinionVersionRepository;

    public function __construct(
        private EntityManagerInterface $em,
        private FollowerRepository $followerRepository,
        private GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $opinionId, string $notifiedOf, User $user): array
    {
        /** @var Opinion $opinion */
        $opinion = $this->globalIdResolver->resolve(uuidOrGlobalId: $opinionId, userOrAnon: $user);
        $opinionVersion = null;
        if (null === $opinion) {
            /** @var OpinionVersion $opinionVersion */
            $opinionVersion = $this->globalIdResolver->resolve(uuidOrGlobalId: $opinionId, userOrAnon: $user);
        }

        if (!$opinion && !$opinionVersion) {
            throw new UserError(message: 'Can\’t find this opinion or version.');
        }

        if ($opinion && !$this->canBeFollowed(opinion: $opinion)) {
            throw new UserError(message: 'Can\'t subscribe to this opinion.');
        }

        if ($opinionVersion && !$this->versionCanBeFollowed(opinionVersion: $opinionVersion)) {
            throw new UserError(message: 'Can\'t subscribe to this version.');
        }

        $follower = new Follower();
        $follower->setUser(user: $user);
        $opinion ? $follower->setOpinion(opinion: $opinion) : $follower->setOpinionVersion(opinionVersion: $opinionVersion);
        $follower->setNotifiedOf(notifiedOf: $notifiedOf);

        $this->em->flush();

        $totalCount = $opinion
            ? $this->followerRepository->countFollowersOfOpinion(opinion: $opinion)
            : $this->followerRepository->countFollowersOfOpinionVersion(version: $opinionVersion);

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $user);

        return [
            'opinion' => $opinion ?: $opinionVersion,
            'follower' => $user,
            'followerEdge' => $edge,
        ];
    }
}
