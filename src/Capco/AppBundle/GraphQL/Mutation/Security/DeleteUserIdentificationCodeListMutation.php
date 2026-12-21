<?php

namespace Capco\AppBundle\GraphQL\Mutation\Security;

use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\Security\UserIdentificationCodeListRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class DeleteUserIdentificationCodeListMutation implements MutationInterface
{
    use MutationTrait;

    final public const NOT_FOUND = 'NOT_FOUND';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserIdentificationCodeListRepository $repository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $globalId = $input->offsetGet(offset: 'id');

        try {
            $list = $this->getList(globalId: $globalId);
            $this->deleteList(list: $list);

            return ['deletedUserIdentificationCodeListId' => $globalId];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function deleteList(UserIdentificationCodeList $list): void
    {
        $this->em->remove($list);
        $this->em->flush();
    }

    private function getList(string $globalId): UserIdentificationCodeList
    {
        $decoded = GlobalId::fromGlobalId(globalId: $globalId);
        if ($decoded['id']) {
            $list = $this->repository->find(id: $decoded['id']);
            if ($list) {
                return $list;
            }
        }

        throw new UserError(message: self::NOT_FOUND);
    }
}
