<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AlphaProjectController extends CRUDController
{
    public function createProposalAction(string $stepId): Response
    {
        /** @var Project $project */
        $project = $this->admin->getSubject();

        /** @var ProjectAbstractStep $pStep */
        foreach ($project->getSteps() as $pStep) {
            $step = $pStep->getStep();
            if (!$step) {
                throw $this->createAccessDeniedException();
            }
            $stepEqualSelectedStep = $step->getId() === $stepId;
            $stepIsNotCollectStep = $stepEqualSelectedStep && !$step->isCollectStep();
            if ($stepIsNotCollectStep) {
                throw $this->createAccessDeniedException();
            }
            $collectStepDontHaveProposalForm
                = $step->isCollectStep() && $stepEqualSelectedStep && !$step->getProposalForm();
            if ($collectStepDontHaveProposalForm) {
                throw $this->createAccessDeniedException();
            }
        }
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/AlphaProject/createProposal.html.twig',
            parameters: [
                'object' => $this->admin->getSubject(),
                'form' => $this->admin->getForm()->createView(),
                'action' => 'create',
                'stepId' => $stepId,
            ]
        );
    }

    public function editAnalysisAction(): Response
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editContributorsAction()
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editProposalsAction()
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editQuestionnaireRepliesAction()
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function indexProposalsAction()
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editParticipantsAction()
    {
        $this->throwIfNoAccess();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editDebateAction(string $slug)
    {
        $this->throwIfNoAccess();

        /** @var Project $project */
        $project = $this->admin->getSubject();
        $matching = $project
            ->getSteps()
            ->map(func: fn (ProjectAbstractStep $pas) => $pas->getStep())
            ->matching(criteria: AbstractStepRepository::createSlugCriteria(slug: $slug))
        ;
        if (0 === $matching->count()) {
            throw $this->createNotFoundException();
        }

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    public function editAction(Request $request): Response
    {
        if (!$this->isGranted(attribute: ProjectVoter::EDIT, subject: $this->admin->getSubject())) {
            throw $this->createAccessDeniedException();
        }

        return $this->renderWithExtraParams(view: '@CapcoAdmin/AlphaProject/create.html.twig', parameters: [
            'object' => $this->admin->getSubject(),
            'form' => $this->admin->getForm()->createView(),
            'action' => 'edit',
        ]);
    }

    private function throwIfNoAccess(): void
    {
        if (!$this->isGranted(attribute: ProjectVoter::VIEW, subject: $this->admin->getSubject())) {
            throw $this->createAccessDeniedException();
        }
    }
}
