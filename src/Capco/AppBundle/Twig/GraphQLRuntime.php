<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ConsultationRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Twig\Extension\RuntimeExtensionInterface;

class GraphQLRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly CollectStepRepository $collectStepRepo,
        private readonly QuestionnaireRepository $questionnaireRepo,
        private readonly ConsultationRepository $consultationRepository,
        private readonly ProjectRepository $projectRepo
    ) {}

    public function getOffsetToCursor(int $key): string
    {
        return ConnectionBuilder::offsetToCursor(offset: $key);
    }

    public function getCollectSteps(): array
    {
        $steps = $this->collectStepRepo->findAll();

        $mappedSteps = [];

        foreach ($steps as $key => $step) {
            $mappedSteps[$key] = [
                'id' => GlobalId::toGlobalId(type: 'CollectStep', id: $step->getId()),
                'label' => (string) $step,
            ];
        }

        return $mappedSteps;
    }

    public function getQuestionnaires(): array
    {
        $questionnaires = $this->questionnaireRepo->findAll();

        $mappedQuestionnaires = [];

        foreach ($questionnaires as $key => $questionnaire) {
            $mappedQuestionnaires[$key] = [
                'id' => GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaire->getId()),
                'label' => (string) $questionnaire,
            ];
        }

        return $mappedQuestionnaires;
    }

    public function getConsultations(): array
    {
        $consultations = $this->consultationRepository->findAll();

        $mappedConsultations = [];

        foreach ($consultations as $key => $consultation) {
            $mappedConsultations[$key] = [
                'id' => GlobalId::toGlobalId(type: 'Consultation', id: $consultation->getId()),
                'label' => (string) $consultation,
            ];
        }

        return $mappedConsultations;
    }

    public function getProjects(): array
    {
        $projects = $this->projectRepo->findAll();

        $mappedProjects = [];

        foreach ($projects as $key => $project) {
            $mappedProjects[$key] = [
                'id' => GlobalId::toGlobalId(type: 'Project', id: $project->getId()),
                'label' => (string) $project,
            ];
        }

        return $mappedProjects;
    }
}
