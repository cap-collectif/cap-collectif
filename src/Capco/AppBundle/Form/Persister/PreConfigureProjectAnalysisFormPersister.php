<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Mutation\ConfigureAnalysisMutation;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class PreConfigureProjectAnalysisFormPersister
{
    public function __construct(
        private readonly ConfigureAnalysisMutation $configureAnalysisMutation,
        private readonly AbstractStepRepository $abstractStepRepository,
        private readonly StatusRepository $statusRepository
    ) {}

    /**
     * @param array<string, mixed> $input
     */
    public function configureAnalysisForm(array $input, User $viewer, Project $project, array $proposalFormTitleToIdMap, array $questionnaireTitleToIdMap)
    {
        if (empty($input)) {
            return;
        }

        $input['proposalFormId'] = $proposalFormTitleToIdMap[$input['proposalFormId']];
        $input['evaluationFormId'] = GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaireTitleToIdMap[$input['evaluationFormId']]);

        $analysisStep = $this->abstractStepRepository->findOneByProjectAndStepLabel(project: $project, stepLabel: $input['analysisStepId']);
        $input['analysisStepId'] = GlobalId::toGlobalId(type: 'SelectionStep', id: $analysisStep->getId());

        if ($input['moveToSelectionStepId'] ?? null) {
            $selectionStep = $this->abstractStepRepository->findOneByProjectAndStepLabel(project: $project, stepLabel: $input['moveToSelectionStepId']);
            $input['moveToSelectionStepId'] = GlobalId::toGlobalId(type: 'SelectionStep', id: $selectionStep->getId());
            $selectionStepStatuses = $this->statusRepository->getByProjectAndStepAndStatusTitle(project: $project, step: $selectionStep, statusesTitle: [$input['selectionStepStatusId']]);
            if ($selectionStepStatuses) {
                $input['selectionStepStatusId'] = $selectionStepStatuses[0]->getId();
            }
        }

        $unfavourableStatus = $this->statusRepository->getByProjectAndStepAndStatusTitle(project: $project, step: $analysisStep, statusesTitle: $input['unfavourableStatuses']);
        $mappedUnfavourableStatus = [];

        foreach ($unfavourableStatus as $key => $unfavourableStatus2) {
            $mappedUnfavourableStatus[$key] = $unfavourableStatus2->getId();
        }

        $input['unfavourableStatuses'] = $mappedUnfavourableStatus;

        if ($input['favourableStatus'] ?? null) {
            $favourableStatuses = $this->statusRepository->getByProjectAndStepAndStatusTitle(project: $project, step: $analysisStep, statusesTitle: [$input['favourableStatus']]);
            if ($favourableStatuses) {
                $input['favourableStatus'] = $favourableStatuses[0]->getId();
            }
        }

        $this->configureAnalysisMutation->__invoke(args: new Argument(rawArguments: ['input' => $input]), viewer: $viewer);
    }
}
