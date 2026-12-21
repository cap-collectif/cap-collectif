<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UpdateFollowOpinionMutation implements MutationInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OpinionRepository $opinionRepository,
        private readonly OpinionVersionRepository $versionRepository,
        private readonly FollowerRepository $followerRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $opinionId, string $notifiedOf, User $user): array
    {
        $opinionGlobalId = GlobalId::fromGlobalId(globalId: $opinionId)['id'];

        /** @var Opinion $opinion */
        $opinion = $this->opinionRepository->find(id: $opinionGlobalId);

        /** @var OpinionVersion $version */
        $version = $this->versionRepository->find(id: $opinionGlobalId);

        if (!$opinion && !$version) {
            throw new UserError(message: 'Can\'t find the opinion or version.');
        }
        if (!$user instanceof User) {
            throw new UserError(message: 'User is different than user follower');
        }

        /** @var Follower $follower */
        $follower = $opinion
            ? $this->followerRepository->findOneBy(criteria: ['user' => $user, 'opinion' => $opinion])
            : $this->followerRepository->findOneBy(criteria: ['user' => $user, 'opinionVersion' => $version]);

        if (!$follower) {
            throw new UserError(message: 'Can\'t find the follower');
        }

        if ($notifiedOf) {
            $follower->setNotifiedOf(notifiedOf: $notifiedOf);
            $this->em->flush();
        }

        $totalCount = $opinion
            ? $this->followerRepository->countFollowersOfOpinion(opinion: $opinion)
            : $this->followerRepository->countFollowersOfOpinionVersion(version: $version);

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $user);

        return [
            'opinion' => $opinion ?: $version,
            'follower' => $follower,
            'followerEdge' => $edge,
        ];
    }
}
