<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Enum\ErrorCode\DeleteOfficialResponseErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class DeleteOfficialResponseMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $resolver,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);
        $id = $input->offsetGet(offset: 'id');

        try {
            $officialResponse = $this->getOfficialResponse(id: $id, user: $user);
            $this->em->remove($officialResponse);
        } catch (UserError $exception) {
            return ['error' => $exception->getMessage()];
        }

        return compact(var_name: 'id');
    }

    private function getOfficialResponse(string $id, User $user): OfficialResponse
    {
        $officialResponse = $this->resolver->resolve(uuidOrGlobalId: $id, userOrAnon: $user);
        if (null === $officialResponse) {
            throw new UserError(message: DeleteOfficialResponseErrorCode::ID_NOT_FOUND);
        }

        return $officialResponse;
    }
}
