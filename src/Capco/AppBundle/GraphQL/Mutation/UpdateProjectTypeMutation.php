<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProjectTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateProjectTypeMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly ProjectTypeRepository $repository,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return array<string, ProjectType>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);

        $id = $args->offsetGet(offset: 'id');
        $projectType = $this->repository->find(id: $id);
        if (!$projectType instanceof ProjectType) {
            throw new UserError(message: sprintf('ProjectType with id: %s not found.', $id));
        }

        $projectType->setColor(color: $args->offsetGet(offset: 'color'));
        $this->em->flush();

        $cacheDriver = $this->em->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: ProjectTypeRepository::findAllCacheKey());

        return ['projectType' => $projectType];
    }
}
