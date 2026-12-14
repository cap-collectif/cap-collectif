<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProjectTab;

use Capco\AppBundle\Form\Persister\ProjectTab\CreateProjectTabPersister;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

abstract class AbstractCreateProjectTabMutation extends AbstractProjectTabMutation implements MutationInterface
{
    public function __construct(
        private readonly CreateProjectTabPersister $createProjectTabPersister,
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        parent::__construct(em: $em, globalIdResolver: $globalIdResolver, authorizationChecker: $authorizationChecker);
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->normalizeInput(input: $input);

        return $this->createProjectTabPersister->persist(projectTabClass: $this->getProjectTabClass(), input: $input, viewer: $viewer);
    }

    public function isGranted(string $projectId, ?User $viewer = null): bool
    {
        return $this->canEditProject(project: $this->getProject(projectId: $projectId, viewer: $viewer));
    }

    abstract protected function getProjectTabClass(): string;
}
