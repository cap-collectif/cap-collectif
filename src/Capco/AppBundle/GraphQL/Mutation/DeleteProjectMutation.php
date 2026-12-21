<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteProjectMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly Indexer $indexer,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $id = $input->offsetGet(offset: 'id');

        $project = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);
        if (!$project instanceof Project) {
            throw new UserError(message: sprintf('Unknown project with id "%s"', $id));
        }

        $this->indexer->remove(
            entityFQN: ClassUtils::getClass(object: $project),
            identifier: $project->getId()
        );
        $this->indexer->finishBulk();

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::DELETE,
            description: sprintf('le projet %s', $project->getTitle()),
            entityType: Project::class,
            entityId: $project->getId()
        );

        $this->em->remove($project);
        $this->em->flush();

        return ['deletedProjectId' => $id];
    }

    public function isGranted(string $projectId, User $viewer): bool
    {
        $project = $this->globalIdResolver->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer);

        if ($project) {
            return $this->authorizationChecker->isGranted(ProjectVoter::DELETE, $project);
        }

        return false;
    }
}
