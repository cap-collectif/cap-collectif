<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class DeleteArgumentMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private ArgumentRepository $argumentRepo,
        private RedisStorageHelper $redisStorage
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $user): array
    {
        $this->formatInput(input: $input);
        $argumentGlobalId = $input->offsetGet(offset: 'argumentId');
        $argumentId = GlobalId::fromGlobalId(globalId: $argumentGlobalId)['id'];

        /** @var Argument $argument */
        $argument = $this->argumentRepo->find(id: $argumentId);

        if (!$argument) {
            throw new UserError(message: 'Unknown argument with id: ' . $argumentId);
        }

        if ($user !== $argument->getAuthor()) {
            throw new UserError(message: 'You are not the author of argument with id: ' . $argumentId);
        }

        if (!$argument->canBeDeleted(user: $user)) {
            throw new UserError(message: 'Uncontributable argument.');
        }

        $argumentable = $argument->getRelated();

        $this->em->remove($argument);
        $this->em->flush();
        $this->redisStorage->recomputeUserCounters(user: $user);

        return ['argumentable' => $argumentable, 'deletedArgumentId' => $argumentGlobalId];
    }
}
