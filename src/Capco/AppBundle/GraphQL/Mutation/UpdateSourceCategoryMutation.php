<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\SourceCategory;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SourceCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateSourceCategoryMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly SourceCategoryRepository $repository,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return array<string, SourceCategory>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);

        $id = $args->offsetGet(offset: 'id');
        $sourceCategory = $this->repository->find(id: $id);
        if (!$sourceCategory instanceof SourceCategory) {
            throw new UserError(message: sprintf('SourceCategory with id: %s not found.', $id));
        }

        if ($args->offsetExists(offset: 'title') && null !== $args->offsetGet(offset: 'title')) {
            $title = trim(string: (string) $args->offsetGet(offset: 'title'));
            if ('' === $title) {
                throw new UserError(message: 'Title cannot be empty.');
            }
            $sourceCategory->setTitle(title: $title);
            $sourceCategory->mergeNewTranslations();
        }

        if ($args->offsetExists(offset: 'isEnabled') && null !== $args->offsetGet(offset: 'isEnabled')) {
            $sourceCategory->setIsEnabled(isEnabled: (bool) $args->offsetGet(offset: 'isEnabled'));
        }

        $this->em->flush();

        return ['sourceCategory' => $sourceCategory];
    }
}
