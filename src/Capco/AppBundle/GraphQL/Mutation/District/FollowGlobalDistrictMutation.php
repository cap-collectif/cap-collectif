<?php

namespace Capco\AppBundle\GraphQL\Mutation\District;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

class FollowGlobalDistrictMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FollowerRepository $followerRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $globalDistrictId = $input->offsetGet(offset: 'globalDistrictId');
        $globalDistrict = $this->globalDistrictRepository->find(id: $globalDistrictId);

        if (!$globalDistrict instanceof GlobalDistrict) {
            return [
                'globalDistrict' => null,
                'follower' => $viewer,
                'followerEdge' => null,
                'errorCode' => UnfollowGlobalDistrictMutation::DISTRICT_NOT_FOUND,
            ];
        }
        $follower = new Follower();
        $follower->setUser(user: $viewer);
        $follower->setGlobalDistrict(globalDistrict: $globalDistrict);
        $follower->setNotifiedOf(notifiedOf: FollowerNotifiedOfInterface::ALL);
        $globalDistrict->addFollower(follower: $follower);

        $this->entityManager->persist($follower);
        $this->entityManager->flush();

        $totalCount = $this->followerRepository->countFollowersOfGlobalDistrict(globalDistrict: $globalDistrict);
        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $viewer);

        return [
            'globalDistrict' => $globalDistrict,
            'follower' => $viewer,
            'followerEdge' => $edge,
        ];
    }
}
