<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\PresentationStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\ProjectAuthorTransformer;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\HtmlSanitizationHelperTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\ProjectAbstractStepRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\AlphaProjectFormType;
use Capco\UserBundle\Form\Type\ProjectAuthorsFormType;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UpdateNewProjectMutation implements MutationInterface
{
    use HtmlSanitizationHelperTrait;
    use MutationTrait;

    final public const NO_GROUP_WHEN_MANDATORY = 'NO_GROUP_WHEN_MANDATORY';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly ProjectAuthorTransformer $transformer,
        private readonly Publisher $publisher,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProjectAbstractStepRepository $projectAbstractStepRepository,
        private readonly TranslatorInterface $translator,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        $projectId = $input->offsetGet(offset: 'projectId');
        $project = $this->getProject(projectId: $projectId, viewer: $viewer);

        $this->setAuthors(arguments: $arguments, viewer: $viewer, project: $project);
        $this->setRestrictedViewerGroups(arguments: $arguments);
        if ($this->shouldHaveGroupsButDoesnt(arguments: $arguments)) {
            return ['project' => null, 'errorCode' => self::NO_GROUP_WHEN_MANDATORY];
        }
        $this->setDistricts(arguments: $arguments, project: $project);
        $hasDescription = $this->handleDescription(arguments: $arguments, project: $project);
        $this->handleSteps(arguments: $arguments, project: $project, viewer: $viewer, hasDescription: $hasDescription);
        $this->handleProposalStepSplitView(isProposalStepSplitViewEnabled: $arguments['isProposalStepSplitViewEnabled'], project: $project);

        if ($arguments['owner'] ?? null) {
            unset($arguments['owner']);
        }

        if ($arguments['projectId'] ?? null) {
            unset($arguments['projectId']);
        }

        $form = $this->formFactory->create(type: AlphaProjectFormType::class, data: $project);
        $form->submit(submittedData: $arguments, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->persist($project);
            $this->em->flush();

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::EDIT,
                description: sprintf('le projet %s', $project->getTitle())
            );
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        return ['project' => $project, 'errorCode' => null];
    }

    public function getProject(string $projectId, User $viewer): Project
    {
        $project = $this->globalIdResolver->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer);
        if (!$project) {
            throw new UserError(message: sprintf('Unknown project "%d"', $projectId));
        }

        return $project;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function setAuthors(array &$arguments, User $viewer, Project $project): void
    {
        if ($viewer->isOnlyProjectAdmin()) {
            $arguments['authors'] = [GlobalId::toGlobalId(type: 'User', id: $viewer->getId())];
        }

        $this->transformer->setProject(project: $project);

        $form = $this->formFactory->create(type: ProjectAuthorsFormType::class, data: $project);

        $form->submit(
            submittedData: ['authors' => $this->transformer->transformUsers(usersGlobalId: $arguments['authors'])],
            clearMissing: false
        );

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->flush();
        } catch (DriverException $e) {
            $this->logger->error(message: __METHOD__ . ' => ' . $e->getCode() . ' : ' . $e->getMessage());

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        unset($arguments['authors']);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function setDistricts(array &$arguments, Project $project): void
    {
        if (empty($arguments['districts'])) {
            return;
        }

        $previousDistricts = $project->getProjectDistrictPositionersIds();

        $mappedValues = [];

        foreach ($arguments['districts'] as $key => $districtGlobalId) {
            $mappedValues[$key] = GlobalId::fromGlobalId(globalId: $districtGlobalId)['id'];
        }

        $arguments['districts'] = $mappedValues;

        $newDistricts = array_diff($arguments['districts'], $previousDistricts);
        if ($newDistricts) {
            $this->notifyOnNewProjectInDistrict(globalDistrictsId: $newDistricts, project: $project);
        }
    }

    public function handleSteps(&$arguments, Project $project, User $viewer, bool $hasDescription): void
    {
        $stepIds = [];

        foreach ($arguments['steps'] as $key => $stepId2) {
            $stepIds[$key] = GlobalId::fromGlobalId(globalId: $stepId2)['id'] ?? $stepId2;
        }

        $steps = $project->getRealSteps();
        // the deletion of the presentation step is handled in handleDescription method, so we can filter it here
        $oldStepsWithoutPresentationStep = array_filter(array: $steps, callback: fn (AbstractStep $step) => false === $step instanceof PresentationStep);

        $oldStepsId = [];

        foreach ($oldStepsWithoutPresentationStep as $key => $step2) {
            $oldStepsId[$key] = $step2->getId();
        }

        $stepIdsToDelete = array_diff($oldStepsId, $stepIds);

        foreach ($stepIdsToDelete as $stepId) {
            $projectAbstractStep = $this->projectAbstractStepRepository->findOneBy(criteria: [
                'step' => $stepId,
            ]);
            $project->removeStep(step: $projectAbstractStep);

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::DELETE,
                description: sprintf('l\'étape %s du projet %s', $projectAbstractStep->getStep()->getTitle(), $projectAbstractStep->getProject()->getTitle()),
                entityType: AbstractStep::class,
                entityId: $projectAbstractStep->getStep()->getId()
            );
        }

        foreach ($stepIds as $index => $stepId) {
            // if we have a description it means we have a presentation step in position 1, so we recompute the position starting at position 2 instead of 1
            $offset = $hasDescription ? 2 : 1;
            $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
            $projectAbstractStep = $this->projectAbstractStepRepository->findOneBy(criteria: [
                'project' => $project,
                'step' => $step,
            ]);
            if (!$projectAbstractStep) {
                $projectAbstractStep = (new ProjectAbstractStep())
                    ->setProject(project: $project)
                    ->setStep(step: $step)
                ;
                $this->em->persist($projectAbstractStep);
            }
            $projectAbstractStep->setPosition(position: $index + $offset);
            $project->addStep(step: $projectAbstractStep);
        }

        unset($arguments['steps']);
    }

    public function isGranted(string $projectId, ?User $viewer): bool
    {
        $project = $this->getProject(projectId: $projectId, viewer: $viewer);

        return $this->authorizationChecker->isGranted(ProjectVoter::EDIT, $project);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function setRestrictedViewerGroups(array &$arguments): void
    {
        if (ProjectVisibilityMode::VISIBILITY_CUSTOM !== $arguments['visibility']) {
            $arguments['restrictedViewerGroups'] = [];

            return;
        }

        if (empty($arguments['restrictedViewerGroups'])) {
            return;
        }

        $mappedValues = [];

        foreach ($arguments['restrictedViewerGroups'] as $key => $groupGlobalId) {
            $mappedValues[$key] = GlobalId::fromGlobalId(globalId: $groupGlobalId)['id'];
        }

        $arguments['restrictedViewerGroups'] = $mappedValues;
    }

    private function notifyOnNewProjectInDistrict(array $globalDistrictsId, Project $project): void
    {
        $globalDistrictsId = array_values(array: $globalDistrictsId);
        foreach ($globalDistrictsId as $globalDistrict) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROJECT_DISTRICT_NOTIFICATION,
                message: new Message(
                    body: json_encode(value: [
                        'globalDistrict' => $globalDistrict,
                        'projectId' => $project->getId(),
                    ])
                )
            );
        }
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return bool Whether the project has a description
     */
    private function handleDescription(array &$arguments, Project $project): bool
    {
        if (false === \array_key_exists(key: 'description', array: $arguments)) {
            return false;
        }

        $description = $arguments['description'];
        unset($arguments['description']);

        $presentationStep = $project->getFirstStep() instanceof PresentationStep ? $project->getFirstStep() : null;

        if (!$description && $presentationStep) {
            $project->removeStep(step: $presentationStep->getProjectAbstractStep());

            return false;
        }

        if (!$description || $this->hasOnlyEmptyHtmlTags(string: $description)) {
            return false;
        }

        $presentationStep ??= new PresentationStep();

        $title = $label = $this->translator->trans(id: 'presentation_step', parameters: [], domain: 'CapcoAppBundle');
        $presentationStep->setBody(body: $description);
        $presentationStep->setTitle(title: $title);
        $presentationStep->setLabel(label: $label);

        $projectAbstractStep = $presentationStep->getProjectAbstractStep() ?? new ProjectAbstractStep();
        $projectAbstractStep->setStep(step: $presentationStep);
        $projectAbstractStep->setPosition(position: 1);
        $presentationStep->setProjectAbstractStep(projectAbstractStep: $projectAbstractStep);
        $project->addStep(step: $projectAbstractStep);

        return true;
    }

    private function handleProposalStepSplitView(?bool $isProposalStepSplitViewEnabled, Project $project): void
    {
        if (null === $isProposalStepSplitViewEnabled) {
            return;
        }

        $project->setIsProposalStepSplitViewEnabled(isProposalStepSplitViewEnabled: $isProposalStepSplitViewEnabled);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function shouldHaveGroupsButDoesnt(array $arguments): bool
    {
        if (
            !\array_key_exists(key: 'visibility', array: $arguments)
            || ProjectVisibilityMode::VISIBILITY_CUSTOM !== $arguments['visibility']
        ) {
            return false;
        }

        return !\array_key_exists(key: 'restrictedViewerGroups', array: $arguments)
            || !\is_array(value: $arguments['restrictedViewerGroups'])
            || 0 === \count(value: $arguments['restrictedViewerGroups']);
    }
}
