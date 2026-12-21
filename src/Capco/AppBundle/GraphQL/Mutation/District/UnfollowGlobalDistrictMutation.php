<?php

namespace Capco\AppBundle\GraphQL\Mutation\District;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UnfollowGlobalDistrictMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    final public const DISTRICT_NOT_FOUND = 'DISTRICT_NOT_FOUND';
    final public const FOLLOWER_NOT_FOUND = 'FOLLOWER_NOT_FOUND';

    public function __construct(
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FollowerRepository $followerRepository
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $globalDistrictId = $input->offsetGet(offset: 'globalDistrictId');
        $globalDistrict = $this->globalDistrictRepository->find(id: $globalDistrictId);

        if (!$globalDistrict instanceof GlobalDistrict) {
            return $this->generateErrorPayload(message: self::DISTRICT_NOT_FOUND);
        }

        $follower = $this->followerRepository->findOneBy(criteria: [
            'user' => $viewer,
            'globalDistrict' => $globalDistrict,
        ]);
        if (!$follower instanceof Follower) {
            return $this->generateErrorPayload(message: self::FOLLOWER_NOT_FOUND);
        }
        $globalDistrict->removeFollower(follower: $follower);
        $this->entityManager->remove($follower);
        $this->entityManager->flush();

        return [
            'globalDistrict' => $globalDistrict,
            'unfollowerId' => $viewer->getId(),
        ];
    }

    /**
     * @return array{globalDistrict: null, unfollowerId: null, errorCode: string}
     */
    private function generateErrorPayload(string $message): array
    {
        return ['globalDistrict' => null, 'unfollowerId' => null, 'errorCode' => $message];
    }
}
