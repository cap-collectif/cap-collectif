<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProjectTab;

use Capco\AppBundle\Form\Persister\ProjectTab\UpdateProjectTabPersister;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

abstract class AbstractUpdateProjectTabMutation extends AbstractProjectTabMutation implements MutationInterface
{
    public function __construct(
        private readonly UpdateProjectTabPersister $updateProjectTabPersister,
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

        return $this->updateProjectTabPersister->persist(projectTabClass: $this->getProjectTabClass(), input: $input, viewer: $viewer);
    }

    public function isGranted(string $tabId, ?User $viewer = null): bool
    {
        $tab = $this->getProjectTab(tabId: $tabId, viewer: $viewer);

        return $this->canEditProject(project: $tab?->getProject());
    }

    abstract protected function getProjectTabClass(): string;
}
