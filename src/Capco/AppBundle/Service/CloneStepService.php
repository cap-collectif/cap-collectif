<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\Interfaces\DefaultStatusInterface;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\NotificationsConfiguration\QuestionnaireNotificationConfiguration;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CloneStepService
{
    final public const COPY_TITLE_PREFIX = 'copy-of';

    /**
     * @var array<string, Status>
     */
    private array $statusCloneCache;

    /**
     * @var array<string, ProjectAbstractStep>
     */
    private array $stepCloneCache;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator
    ) {
        $this->statusCloneCache = [];
        $this->stepCloneCache = [];
    }

    public function cloneProject(Project $originalProject, User $viewer): Project
    {
        $clonedProject = $this->getClonedProject(originalProject: $originalProject, viewer: $viewer);
        $this->cloneProjectAuthors(originalProject: $originalProject, clonedProject: $clonedProject);
        $this->cloneThemes(originalProject: $originalProject, clonedProject: $clonedProject);

        $clonedProject->resetSteps();

        foreach ($originalProject->getSteps() as $originalAbstractStep) {
            $clonedAbstractStep = $this->cloneAbstractStep(originalAbstractStep: $originalAbstractStep, clonedProject: $clonedProject, originalProject: $originalProject);
            $clonedProject->addStep(step: $clonedAbstractStep);
        }

        $this->entityManager->persist($clonedProject);
        $this->entityManager->flush();

        return $clonedProject;
    }

    private function cloneProjectAuthors(Project $originalProject, Project $clonedProject): void
    {
        foreach ($originalProject->getAuthors() as $author) {
            $clonedAuthor = clone $author;
            $clonedAuthor->setProject($clonedProject);
            $clonedProject->addAuthor(projectAuthor: $clonedAuthor);
        }
    }

    private function cloneThemes(Project $originalProject, Project $clonedProject): void
    {
        foreach ($originalProject->getThemes() as $theme) {
            $clonedProject->addTheme(theme: $theme);
        }
    }

    private function cloneAbstractStep(
        ProjectAbstractStep $originalAbstractStep,
        Project $clonedProject,
        Project $originalProject
    ): ProjectAbstractStep {
        $clonedAbstractStep = $this->getOrCloneStep(abstractStep: $originalAbstractStep, clonedProject: $clonedProject);

        /** @var AbstractStep $originalStep */
        $originalStep = $originalAbstractStep->getStep();
        $clonedStep = $clonedAbstractStep->getStep();

        $this->cloneStepStatus(originalStep: $originalStep, clonedAbstractStep: $clonedAbstractStep, clonedStep: $clonedStep);

        if ($originalStep instanceof CollectStep && ($originalProposalForm = $originalStep->getProposalForm())) {
            $this->cloneAndConfigureCollectStep(clonedAbstractStep: $clonedAbstractStep, proposalForm: $originalProposalForm, originalStep: $originalStep, clonedProject: $clonedProject);
        }

        $this->configureFirstAnalysisStep(originalProject: $originalProject, originalStep: $originalStep, clonedAbstractStep: $clonedAbstractStep);

        return $clonedAbstractStep;
    }

    private function cloneStepStatus(
        AbstractStep $originalStep,
        ProjectAbstractStep $clonedAbstractStep,
        ?AbstractStep $clonedStep
    ): void {
        /** @var Status $status */
        foreach ($originalStep->getStatuses() as $status) {
            $this->getOrCloneStatus(status: $status, clonedAbstractStep: $clonedAbstractStep, stepId: $originalStep->getId());
        }

        if ($originalStep instanceof DefaultStatusInterface && null !== $originalStep->getDefaultStatus()) {
            $clonedStep->setDefaultStatus(
                $this->getOrCloneStatus(
                    status: $originalStep->getDefaultStatus(),
                    clonedAbstractStep: $clonedAbstractStep,
                    stepId: $originalStep->getId()
                )
            );
        }
    }

    private function cloneAndConfigureCollectStep(
        ProjectAbstractStep $clonedAbstractStep,
        ProposalForm $proposalForm,
        AbstractStep $originalStep,
        Project $clonedProject
    ): void {
        $clonedProposalForm = $clonedAbstractStep->getStep()->getProposalForm();
        $proposalFormTitle = $proposalForm->getTitle();

        $this->cloneCollectStepNotificationConfiguration(proposalForm: $proposalForm, clonedProposalForm: $clonedProposalForm);

        $clonedProposalForm->setTitle(
            sprintf('%s %s', $this->translator->trans(id: self::COPY_TITLE_PREFIX), $proposalFormTitle)
        );

        $clonedEvaluationForm = $clonedProposalForm->getEvaluationForm();
        if ($clonedEvaluationForm) {
            $clonedEvaluationForm->setTitle(
                sprintf('%s %s', $this->translator->trans(id: self::COPY_TITLE_PREFIX), $proposalFormTitle)
            );
            $this->cloneQuestionnaireNotificationConfiguration(
                originalQuestionnaire: $proposalForm->getEvaluationForm(),
                clonedQuestionnaire: $clonedEvaluationForm
            );
        }

        if ($proposalAnalysisConfiguration = $proposalForm->getAnalysisConfiguration()) {
            /** @var AnalysisConfiguration $clonedAnalysisConfiguration */
            $clonedAnalysisConfiguration = $clonedAbstractStep
                ->getStep()
                ->getProposalForm()
                ->getAnalysisConfiguration()
            ;

            if ($proposalAnalysisConfiguration->getEvaluationForm()) {
                $this->cloneQuestionnaireNotificationConfiguration(
                    originalQuestionnaire: $proposalAnalysisConfiguration->getEvaluationForm(),
                    clonedQuestionnaire: $clonedAnalysisConfiguration->getEvaluationForm()
                );
            }

            if ($proposalAnalysisConfiguration->getSelectionStepStatus()) {
                $clonedAnalysisConfiguration->setSelectionStepStatus(
                    selectionStepStatus: $this->getOrCloneStatus(
                        status: $proposalAnalysisConfiguration->getSelectionStepStatus(),
                        clonedAbstractStep: $clonedAbstractStep,
                        stepId: $originalStep->getId()
                    )
                );
            }

            if (
                $analysisConfigFavourableStatus = $proposalAnalysisConfiguration->getFavourableStatus()
            ) {
                $clonedAnalysisConfiguration->setFavourableStatus(
                    favourableStatus: $this->getOrCloneStatus(
                        status: $analysisConfigFavourableStatus,
                        clonedAbstractStep: $clonedAbstractStep,
                        stepId: $originalStep->getId()
                    )
                );
            }
            if ($selectionStep = $proposalAnalysisConfiguration->getMoveToSelectionStep()) {
                /** @var SelectionStep $clonedSelectionStep */
                $clonedSelectionStep = $this->getOrCloneStep(
                    abstractStep: $selectionStep->getProjectAbstractStep(),
                    clonedProject: $clonedProject
                )->getStep();
                $clonedAnalysisConfiguration->setMoveToSelectionStep(moveToSelectionStep: $clonedSelectionStep);
            }
            foreach (
                $proposalAnalysisConfiguration->getUnfavourableStatuses() as $unfavourableStatus
            ) {
                $clonedUnfavourableStatus = $this->getOrCloneStatus(
                    status: $unfavourableStatus,
                    clonedAbstractStep: $clonedAbstractStep,
                    stepId: $originalStep->getId()
                );
                $clonedAnalysisConfiguration->addUnfavourableStatus(
                    favourableStatus: $clonedUnfavourableStatus
                );
            }
        }
    }

    private function configureFirstAnalysisStep(
        Project $originalProject,
        AbstractStep $originalStep,
        ProjectAbstractStep $clonedAbstractStep
    ): void {
        if (
            $originalProject->getFirstAnalysisStep()
            && $originalProject->getFirstAnalysisStep()->getId() === $originalStep->getId()
        ) {
            $clonedAbstractStep
                ->getStep()
                ->getProposalForm()
                ->getAnalysisConfiguration()
                ->setAnalysisStep($clonedAbstractStep->getStep())
            ;
        }
    }

    private function getClonedProject(Project $originalProject, User $viewer): Project
    {
        $clonedProject = clone $originalProject;
        $clonedProject->setTitle(title: $this->translator->trans(id: self::COPY_TITLE_PREFIX) . ' ' . $originalProject->getTitle());
        $clonedProject->setSlug(slug: self::COPY_TITLE_PREFIX . '-' . $originalProject->getSlug());

        $projectVisibility = ProjectVisibilityMode::VISIBILITY_ADMIN;

        $owner = $clonedProject->getOwner();
        $organization = $viewer->getOrganization();
        $ownerIsOrganization = null !== $owner && null !== $organization && $owner === $organization;

        if (
            $clonedProject->getCreator()?->getId() === $viewer->getId()
            || $ownerIsOrganization
        ) {
            $projectVisibility = ProjectVisibilityMode::VISIBILITY_ME;
        }

        if (ProjectVisibilityMode::VISIBILITY_CUSTOM === $originalProject->getVisibility()) {
            $clonedProject->setRestrictedViewerGroups(restrictedViewerGroups: new ArrayCollection());
        }

        $clonedProject->setVisibility(visibility: $projectVisibility);

        return $clonedProject;
    }

    private function cloneQuestionnaireNotificationConfiguration(
        Questionnaire $originalQuestionnaire,
        Questionnaire $clonedQuestionnaire
    ): void {
        $notificationsConfiguration = $originalQuestionnaire->getNotificationsConfiguration();

        $newNotificationsConfiguration = (new QuestionnaireNotificationConfiguration())
            ->setOnQuestionnaireReplyUpdate(
                onQuestionnaireReplyUpdate: $notificationsConfiguration->isOnQuestionnaireReplyUpdate()
            )
            ->setOnQuestionnaireReplyCreate(
                onQuestionnaireReplyCreate: $notificationsConfiguration->isOnQuestionnaireReplyCreate()
            )
            ->setOnQuestionnaireReplyDelete(
                onQuestionnaireReplyDelete: $notificationsConfiguration->isOnQuestionnaireReplyDelete()
            )
            ->setEmail(email: $notificationsConfiguration->getEmail())
            ->setQuestionnaire($clonedQuestionnaire)
        ;

        $clonedQuestionnaire->setNotificationsConfiguration(notificationsConfiguration: $newNotificationsConfiguration);
    }

    private function cloneCollectStepNotificationConfiguration(
        ProposalForm $proposalForm,
        ProposalForm $clonedProposalForm
    ): void {
        $notificationsConfiguration = $proposalForm->getNotificationsConfiguration();

        $newNotificationsConfiguration = (new ProposalFormNotificationConfiguration())
            ->setOnCommentCreate(
                onCommentCreate: $notificationsConfiguration->isOnCommentCreate()
            )
            ->setOnCommentUpdate(
                onCommentUpdate: $notificationsConfiguration->isOnCommentUpdate()
            )
            ->setOnCommentDelete(
                onCommentDelete: $notificationsConfiguration->isOnCommentDelete()
            )
            ->setOnProposalNewsCreate(onProposalNewsCreate: $notificationsConfiguration->isOnProposalNewsCreate())
            ->setOnProposalNewsUpdate(onProposalNewsUpdate: $notificationsConfiguration->isOnProposalNewsUpdate())
            ->setOnProposalNewsDelete(onProposalNewsDelete: $notificationsConfiguration->isOnProposalNewsDelete())
            ->setOnCreate(onCreate: $notificationsConfiguration->isOnCreate())
            ->setOnUpdate(onUpdate: $notificationsConfiguration->isOnUpdate())
            ->setOnDelete(onDelete: $notificationsConfiguration->isOnDelete())
        ;

        $clonedProposalForm->setNotificationsConfiguration(configuration: $newNotificationsConfiguration);
    }

    private function getOrCloneStatus(
        Status $status,
        ProjectAbstractStep $clonedAbstractStep,
        string $stepId
    ): Status {
        $cacheKey = $this->buildStatusCacheKey(status: $status, stepId: $stepId);

        if (\array_key_exists(key: $cacheKey, array: $this->statusCloneCache)) {
            return $this->statusCloneCache[$cacheKey];
        }

        $clonedStatus = clone $status;
        $clonedStatus->setStep(
            step: $this->getOrCloneStep(
                abstractStep: $clonedStatus->getStep()->getProjectAbstractStep(),
                clonedProject: $clonedAbstractStep->getProject()
            )->getStep()
        );
        $clonedAbstractStep->getStep()->addStatus(status: $clonedStatus);
        $this->statusCloneCache[$cacheKey] = $clonedStatus;

        return $clonedStatus;
    }

    private function getOrCloneStep(
        ProjectAbstractStep $abstractStep,
        Project $clonedProject
    ): ProjectAbstractStep {
        $cacheKey = $this->buildStepCacheKey(abstractStep: $abstractStep);

        if (\array_key_exists(key: $cacheKey, array: $this->stepCloneCache)) {
            return $this->stepCloneCache[$cacheKey];
        }

        $clonedAbstractStep = clone $abstractStep;
        $clonedAbstractStep->setProject(project: $clonedProject);
        $this->stepCloneCache[$cacheKey] = $clonedAbstractStep;

        return $clonedAbstractStep;
    }

    private function buildStatusCacheKey(Status $status, string $stepId): string
    {
        return $status->getName() . '-' . $status->getColor() . '-' . $stepId;
    }

    private function buildStepCacheKey(ProjectAbstractStep $abstractStep): string
    {
        return $abstractStep->getId() . '-' . $abstractStep->getStep()->getTitle();
    }
}
