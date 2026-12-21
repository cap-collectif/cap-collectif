<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\AppBundle\Service\CloneStepService;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DuplicateProjectMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly CloneStepService $cloneStepService
    ) {}

    /**
     * @return array<string, Project>
     */
    public function __invoke(Argument $input, User $viewer)
    {
        $this->formatInput(input: $input);
        $projectId = $input->offsetGet(offset: 'id');
        $originalProject = $this->globalIdResolver->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer);

        if (!$originalProject instanceof Project) {
            throw new UserError(message: 'This project does not exist.');
        }

        $clonedProject = $this->cloneStepService->cloneProject(originalProject: $originalProject, viewer: $viewer);

        return ['oldProject' => $originalProject, 'newProject' => $clonedProject];
    }

    public function isGranted(string $projectId, User $viewer): bool
    {
        $project = $this->globalIdResolver->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer);

        return $this->authorizationChecker->isGranted(ProjectVoter::DUPLICATE, $project);
    }
}
