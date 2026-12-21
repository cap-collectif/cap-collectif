<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\ProjectAuthorTransformer;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\AlphaProjectFormType;
use Capco\UserBundle\Form\Type\ProjectAuthorsFormType;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class ProjectPersister
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly ProjectAuthorTransformer $transformer,
        private readonly ProjectStepPersister $stepPersister,
        private readonly ProjectRepository $repository,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly Publisher $publisher
    ) {}

    public function persist(Argument $input, User $viewer, ?bool $editMode = false): Project
    {
        $arguments = $input->getArrayCopy();

        if ($viewer->isOnlyProjectAdmin()) {
            $arguments['authors'] = [GlobalId::toGlobalId(type: 'User', id: $viewer->getId())];
        } elseif (\count(value: $arguments['authors']) <= 0) {
            throw new UserError(message: 'You must specify at least one author.');
        }

        $project = (new Project())
            ->setOwner(owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer))
            ->setCreator(creator: $viewer)
        ;
        if (isset($arguments['owner'])) {
            unset($arguments['owner']);
        }
        if (!empty($arguments['restrictedViewerGroups'])) {
            $arguments = $this->getRestrictedViewerGroups(arguments: $arguments);
        }

        if ($editMode) {
            $project = $this->getProject(arguments: $arguments, projectId: $input->offsetGet(offset: 'projectId'), viewer: $viewer);

            unset($arguments['projectId']);
        }
        $this->notifyOnNewProjectInDistrict(arguments: $arguments, project: $project);

        $form = $this->formFactory->create(type: AlphaProjectFormType::class, data: $project);

        [$dataAuthors, $steps] = [$arguments['authors'], $arguments['steps']];
        unset($arguments['authors'], $arguments['steps']);
        $form->submit(submittedData: $arguments);

        if (!$editMode && $viewer->isOnlyProjectAdmin()) {
            // We force the project to restrict it's visibility when a project admin
            // create a new project, but this should only apply on creation
            $project->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_ME);
        }

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->persist($project);
            $this->em->flush();
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        $this->transformer->setProject(project: $project);

        $form = $this->formFactory->create(type: ProjectAuthorsFormType::class, data: $project);

        $form->submit(submittedData: ['authors' => $this->transformer->transformUsers(usersGlobalId: $dataAuthors)], clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->flush();
            $this->stepPersister->persist(project: $project, steps: $steps, viewer: $viewer);
        } catch (DriverException $e) {
            $this->logger->error(message: __METHOD__ . ' => ' . $e->getCode() . ' : ' . $e->getMessage());

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        return $project;
    }

    private function getRestrictedViewerGroups($arguments)
    {
        $mappedValues = [];

        foreach ($arguments['restrictedViewerGroups'] as $key => $groupGlobalId) {
            $mappedValues[$key] = GlobalId::fromGlobalId(globalId: $groupGlobalId)['id'];
        }

        $arguments['restrictedViewerGroups'] = $mappedValues;

        return $arguments;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function getProject(array &$arguments, string $projectId, User $viewer): Project
    {
        $projectId = GlobalId::fromGlobalId(globalId: $projectId)['id'];
        $project = $this->repository->find(id: $projectId);
        if (!$project) {
            throw new UserError(message: sprintf('Unknown project "%d"', $projectId));
        }
        if (
            ProjectVisibilityMode::VISIBILITY_ADMIN === $arguments['visibility']
            && $viewer->isOnlyProjectAdmin()
        ) {
            throw new UserError(message: 'Access denied to this field.');
        }

        return $project;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function notifyOnNewProjectInDistrict(array &$arguments, Project $project): void
    {
        $previousDistricts = $project->getProjectDistrictPositionersIds();

        if (!empty($arguments['districts'])) {
            $mappedValues = [];

            foreach ($arguments['districts'] as $key => $districtGlobalId) {
                $mappedValues[$key] = GlobalId::fromGlobalId(globalId: $districtGlobalId)['id'];
            }

            $arguments['districts'] = $mappedValues;
        }

        $newDistricts = array_diff($arguments['districts'], $previousDistricts);

        if ($newDistricts) {
            foreach ($newDistricts as $id) {
                $this->publisher->publish(
                    messageType: CapcoAppBundleMessagesTypes::PROJECT_DISTRICT_NOTIFICATION,
                    message: new Message(
                        body: json_encode(value: [
                            'globalDistrict' => $id,
                            'projectId' => $project->getId(),
                        ])
                    )
                );
            }
        }
    }
}
