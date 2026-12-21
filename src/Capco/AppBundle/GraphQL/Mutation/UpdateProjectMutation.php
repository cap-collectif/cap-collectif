<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\Persister\GlobalDistrictsPersister;
use Capco\AppBundle\Form\ProjectAuthorTransformer;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\UpdateProjectFormType;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class UpdateProjectMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly ProjectAuthorTransformer $transformer,
        private readonly ProjectRepository $projectRepository,
        private readonly GlobalDistrictsPersister $districtsPersister,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, Project>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $districts = $input->offsetGet(offset: 'districts') ?? [];
        unset($arguments['districts']);
        if (!$input->offsetGet(offset: 'id')) {
            throw new UserError(message: 'You must specify a project.');
        }
        $projectId = GlobalId::fromGlobalId(globalId: $arguments['id'])['id'];

        $arguments['isExternal']
            = isset($arguments['externalLink'])
            || (isset($arguments['isExternal']) && $arguments['isExternal']);

        $project = $this->projectRepository->find(id: $projectId);

        if (!$project instanceof Project) {
            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::EDIT,
            description: sprintf('le projet %s', $project->getTitle()),
            entityType: Project::class,
            entityId: $project->getId()
        );

        $this->transformer->setProject(project: $project);

        if (
            (isset($arguments['authors']) && \count(value: $arguments['authors']) <= 0)
            || (0 === \count(value: $project->getUserAuthors()) && !isset($arguments['authors']))
        ) {
            throw new UserError(message: 'You must specify at least one author.');
        }

        if (isset($arguments['authors'])) {
            $arguments['authors'] = $this->transformer->transformUsers(usersGlobalId: $arguments['authors']);
        }

        unset($arguments['id']);

        $form = $this->formFactory->create(type: UpdateProjectFormType::class, data: $project);

        $form->submit(submittedData: $arguments, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }
        if (\count(value: $districts) > 0) {
            $this->districtsPersister->persist(districtsIds: $districts, project: $project);
        }

        try {
            $this->entityManager->flush();
        } catch (\Exception $e) {
            if (!$e instanceof \RuntimeException) {
                throw $e;
            }

            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getCode() . ' : ' . $e->getMessage()
            );

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        $this->invalidateCache(project: $project);

        return ['project' => $project];
    }

    public function invalidateCache(Project $project): void
    {
        $cacheDriver = $this->entityManager->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(
            id: ProjectRepository::getOneWithoutVisibilityCacheKey(slug: $project->getSlug())
        );
    }
}
