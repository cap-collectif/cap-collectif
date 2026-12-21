<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class DeleteVersionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private OpinionVersionRepository $versionRepo,
        private RedisStorageHelper $redisStorage
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $user): array
    {
        $this->formatInput(input: $input);
        $versionGlobalId = $input->offsetGet(offset: 'versionId');
        $versionId = GlobalId::fromGlobalId(globalId: $versionGlobalId)['id'];
        $version = $this->versionRepo->find(id: $versionId);

        if (!$version) {
            throw new UserError(message: "Unknown version with id: {$versionId}");
        }

        if ($user !== $version->getAuthor()) {
            throw new UserError(message: 'You are not the author of version with id: ' . $versionId);
        }

        $opinion = $version->getParent();

        $this->em->remove($version);
        $this->em->flush();
        $this->redisStorage->recomputeUserCounters(user: $user);

        return ['opinion' => $opinion, 'deletedVersionId' => $versionGlobalId];
    }
}
