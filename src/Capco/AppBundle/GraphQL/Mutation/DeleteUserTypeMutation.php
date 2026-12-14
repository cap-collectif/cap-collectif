<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserTypeRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class DeleteUserTypeMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly UserTypeRepository $userTypeRepository
    ) {}

    /**
     * @return string[]
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function __invoke(string $globalId, User $viewer): array
    {
        $userType = $this->globalIdResolver->resolve(uuidOrGlobalId: $globalId, userOrAnon: $viewer);
        if (null === $userType) {
            throw new UserError(message: sprintf('Unknown userType with globalID: %s', $globalId));
        }
        $this->userTypeRepository->remove(entity: $userType);

        return ['deletedUserTypeId' => $globalId];
    }
}
