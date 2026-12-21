<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\PresentationStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ViewConfiguration;
use Capco\AppBundle\Enum\VoteButtonIcon;
use Capco\AppBundle\Form\Step\CollectStepFormType;
use Capco\AppBundle\Form\Step\ConsultationStepFormType;
use Capco\AppBundle\Form\Step\DebateStepFormType;
use Capco\AppBundle\Form\Step\OtherStepFormType;
use Capco\AppBundle\Form\Step\PresentationStepFormType;
use Capco\AppBundle\Form\Step\QuestionnaireStepFormType;
use Capco\AppBundle\Form\Step\RankingStepFormType;
use Capco\AppBundle\Form\Step\SelectionStepFormType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProjectAbstractStepRepository;
use Capco\AppBundle\Utils\Diff;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class ProjectStepPersister
{
    // A list of step that implements the Global ID, needed by the method `normalize` to correctly determine
    // if we should find the entity in DB by the $step['id'] directly or if we should decode it first.
    // At this point, because it is before the form submission, I can not benefit from the `RelayGlobalIdType`,
    // so I have to explicitly define here what steps implement the global id pattern
    private const GLOBAL_ID_STEP_TYPES = [
        ConsultationStep::TYPE,
        CollectStep::TYPE,
        SelectionStep::TYPE,
        DebateStep::TYPE,
    ];

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
        private readonly AbstractStepRepository $repository,
        private readonly ProjectAbstractStepRepository $pasRepository,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    public function persist(Project $project, array $steps, User $viewer): void
    {
        $steps = $this->normalize(steps: $steps);
        $dbSteps = new ArrayCollection(elements: $project->getRealSteps());
        $userSteps = new ArrayCollection(elements: $steps);
        foreach ($userSteps as $i => $step) {
            [$type, $entity] = $this->getFormEntity(step: $step);
            $form = $this->formFactory->create(type: $type, data: $entity);
            if ($entity instanceof CollectStep || $entity instanceof SelectionStep) {
                $step['sendVoteConfirmationEmail'] ??= $entity->getSendVoteConfirmationEmail();
            }
            if ('questionnaire' === $step['type']) {
                $this->removeStepInPreviousQuestionnaire(parsedStep: $step, dbSteps: $dbSteps);
            }
            if ('collect' === $step['type']) {
                $form->remove(name: 'isProposalModerationEnabled');
                $step['actionButtonLabel'] ??= ActionButtonLabel::VOTE;
                $step['voteButtonIcon'] ??= VoteButtonIcon::THUMB_UP;
                $this->removeAnalysisConfigurationInPreviousCollectStep(step: $step, dbSteps: $dbSteps);
            }
            if ('selection' === $step['type'] && $entity instanceof SelectionStep) {
                $step['actionButtonLabel'] ??= $entity->getActionButtonLabel();
                $step['voteButtonIcon'] ??= $entity->getVoteButtonIcon();
            }
            unset($step['id']);
            if ('collect' === $step['type'] || 'selection' === $step['type']) {
                self::setDefaultMainViewIfNeeded(stepData: $step, project: $project);
            } else {
                unset($step['votesMin'], $step['allowAuthorsToAddNews']);
            }

            $consultations = $this->getConsultationsFromInput(input: $step, viewer: $viewer);

            $form->submit(submittedData: $step);
            if (!$form->isValid()) {
                $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

                throw GraphQLException::fromFormErrors(form: $form);
            }

            /** @var AbstractStep $stepFromData */
            $stepFromData = $form->getData();
            if ($stepFromData instanceof ConsultationStep) {
                $this->updateConsultations(consultations: $consultations, step: $stepFromData);
            }

            $this->setProjectAbstractStepToProject(project: $project, stepFromData: $stepFromData, loopCount: $i);

            $this->setStatusPosition(stepFromData: $stepFromData);
        }

        $this->processToDeleteSteps(dbSteps: $dbSteps, userSteps: $userSteps, project: $project);

        $this->em->flush();
    }

    private function processToDeleteSteps(
        Collection $dbSteps,
        Collection $userSteps,
        Project $project
    ): void {
        $stepsToDelete = Diff::fromCollectionsWithId(a: $dbSteps, b: $userSteps);
        foreach ($stepsToDelete as $stepToDelete) {
            $projectAbstractStep = $this->pasRepository->findOneBy(criteria: ['step' => $stepToDelete]);
            if ($projectAbstractStep) {
                $project->removeStep(step: $projectAbstractStep);
            }
        }
    }

    private function setProjectAbstractStepToProject(
        Project $project,
        AbstractStep $stepFromData,
        int $loopCount
    ): void {
        $pasMatch = $this->pasRepository->findOneBy(criteria: [
            'project' => $project,
            'step' => $stepFromData,
        ]);
        if (!$pasMatch) {
            $pas = new ProjectAbstractStep();
            $pas->setPosition(position: $loopCount + 1)
                ->setProject(project: $project)
                ->setStep(step: $stepFromData)
            ;
            $project->addStep(step: $pas);
            $stepFromData->setProjectAbstractStep(projectAbstractStep: $pas);
        } else {
            $pasMatch->setPosition(position: $loopCount + 1);
        }
    }

    private function setStatusPosition(AbstractStep $stepFromData): void
    {
        foreach ($stepFromData->getStatuses() as $pos => $status) {
            if (null === $status->getPosition()) {
                $status->setPosition($pos);
            }
        }
    }

    /**
     * Normalize user input to map IDs of the step. When submitted, some steps are Relay Global IDs, somes are not.
     * This method return a normalized $steps array with all 'id' values correctly decoded when necessary.
     *
     * @param array $steps The user input
     *
     * @return array The normalized data with correct IDs
     */
    private function normalize(array $steps): array
    {
        $transform = static function (array $step) {
            $overrides = [];
            if (!empty($step['id'])) {
                // The step we are trying to add/update is a global id, so we must decode it before fetching it to the db
                $id = \in_array(needle: $step['type'], haystack: self::GLOBAL_ID_STEP_TYPES, strict: true)
                    ? GlobalId::fromGlobalId(globalId: $step['id'])['id']
                    : $step['id'];
                $overrides = compact(var_name: 'id');
            }

            return array_merge($step, $overrides);
        };

        $mappedSteps = [];

        foreach ($steps as $key => $step) {
            $mappedSteps[$key] = $transform(step: $step);
        }

        return $mappedSteps;
    }

    /**
     * Given a step, returns it's corresponding form class and correct entity based on it's type.
     *
     * @param array $step The user input
     *
     * @return array{string, object} A tuple containing [the form class name, the corresponding entity] based on the step type
     */
    private function getFormEntity(array $step): array
    {
        $formTypeConfig = [
            OtherStep::TYPE => [OtherStepFormType::class, new OtherStep()],
            PresentationStep::TYPE => [PresentationStepFormType::class, new PresentationStep()],
            RankingStep::TYPE => [RankingStepFormType::class, new RankingStep()],
            ConsultationStep::TYPE => [ConsultationStepFormType::class, new ConsultationStep()],
            SelectionStep::TYPE => [SelectionStepFormType::class, new SelectionStep()],
            CollectStep::TYPE => [CollectStepFormType::class, new CollectStep()],
            QuestionnaireStep::TYPE => [QuestionnaireStepFormType::class, new QuestionnaireStep()],
            DebateStep::TYPE => [DebateStepFormType::class, new DebateStep(debate: new Debate())],
        ];
        if (isset($formTypeConfig[$step['type']])) {
            $return = $formTypeConfig[$step['type']];
        } else {
            throw new \LogicException(message: sprintf('Unknown step type given: "%s"', $step['type']));
        }

        if (self::isEditMode(stepData: $step)) {
            $entity = $this->repository->find(id: $step['id']);
            if (null === $entity) {
                throw new UserError(message: 'Unknown step ' . $step['id'] . '.');
            }
            $return[1] = $entity;
        }

        return $return;
    }

    private static function isEditMode(array $stepData): bool
    {
        return isset($stepData['id']) && null !== $stepData['id'] && '' !== $stepData['id'];
    }

    private static function setDefaultMainViewIfNeeded(array &$stepData, Project $project): void
    {
        $stepData['mainView'] ??= $project->getFirstCollectStep()
            ? $project->getFirstCollectStep()->getMainView()
            : ViewConfiguration::GRID;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function getConsultationsFromInput(array &$input, User $viewer): array
    {
        $consultations = [];
        if ('consultation' === $input['type'] && isset($input['consultations'])) {
            foreach ($input['consultations'] as $consultationId) {
                $consultations[] = $this->globalIdResolver->resolve(uuidOrGlobalId: $consultationId, userOrAnon: $viewer);
            }
            unset($input['consultations']);
        }

        return $consultations;
    }

    private function updateConsultations(array $consultations, ConsultationStep $step): void
    {
        $oldConsultations = $step->getConsultations()->toArray();
        $step->getConsultations()->clear();
        $position = 1;
        foreach ($consultations as $consultation) {
            $consultation->setPosition($position);
            $step->addConsultation(consultation: $consultation);
            ++$position;
        }

        foreach ($oldConsultations as $oldConsultation) {
            if (!$step->getConsultations()->contains(element: $oldConsultation)) {
                $oldConsultation->clearStep();
            }
        }
    }

    private function removeStepInPreviousQuestionnaire(
        array $parsedStep,
        ArrayCollection $dbSteps
    ): void {
        $currentStep = null;
        foreach ($dbSteps as $dbStep) {
            if ($dbStep->getId() === $parsedStep['id']) {
                $currentStep = $dbStep;

                break;
            }
        }

        if (!$currentStep) {
            return;
        }

        $parsedQuestionnaire = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $parsedStep['questionnaire']);
        $questionnaire = $currentStep->getQuestionnaire();
        $isSameQuestionnaire = $questionnaire->getId() === $parsedQuestionnaire['id'];

        if ($isSameQuestionnaire) {
            return;
        }

        $questionnaire->setStep(null);
        $this->em->flush();
    }

    /**
     * Remove the analysis configuration in the previous collect step if the new proposal form is different.
     *
     * @param array<string, string>              $step    The user input
     * @param ArrayCollection<int, AbstractStep> $dbSteps The steps in the database
     */
    private function removeAnalysisConfigurationInPreviousCollectStep(array $step, ArrayCollection $dbSteps): void
    {
        // Find the current collect step in the user input
        $currentCollectStep = null;
        foreach ($dbSteps as $dbStep) {
            if (isset($step['id']) && $dbStep->getId() === $step['id'] && $dbStep instanceof CollectStep) {
                $currentCollectStep = $dbStep;

                break;
            }
        }

        // If there's no current collect step or it doesn't have an associated analysis configuration, do nothing
        if (!$currentCollectStep || !$currentCollectStep->getProposalForm() || !$currentCollectStep->getProposalForm()->getAnalysisConfiguration()) {
            return;
        }

        // Remove the analysis configuration for the previous proposal form only if the new proposal form is different
        if (isset($step['proposalForm']) && $step['proposalForm'] === $currentCollectStep->getProposalForm()->getId()) {
            return;
        }

        $this->em->remove($currentCollectStep->getProposalForm()->getAnalysisConfiguration());
        $this->em->flush();
    }
}
