<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\QuestionnaireType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\AppBundle\Security\ProposalFormVoter;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ConfigureAnalysisMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    private $analysisConfigurationRepository;

    public function __construct(
        private ProposalFormRepository $proposalFormRepository,
        private QuestionnaireRepository $questionnaireRepository,
        private AbstractStepRepository $abstractStepRepository,
        private StatusRepository $statusRepository,
        private SelectionStepRepository $selectionStepRepository,
        private EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    public function __invoke(Argument $args, $viewer): array
    {
        $this->formatInput(input: $args);
        $this->preventNullableViewer(viewer: $viewer);

        [
            $proposalFormId,
            $evaluationFormId,
            $analysisStepId,
            $effectiveDate,
            $favourableStatusId,
            $unfavourableStatusesIds,
            $moveToSelectionStepId,
            $selectionStepStatusId,
            $costEstimationEnabled,
            $body,
            $bodyUsingJoditWysiwyg,
        ] = [
            $args->offsetGet(offset: 'proposalFormId'),
            $args->offsetGet(offset: 'evaluationFormId'),
            $args->offsetGet(offset: 'analysisStepId'),
            $args->offsetGet(offset: 'effectiveDate'),
            $args->offsetGet(offset: 'favourableStatus'),
            $args->offsetGet(offset: 'unfavourableStatuses'),
            $args->offsetGet(offset: 'moveToSelectionStepId'),
            $args->offsetGet(offset: 'selectionStepStatusId'),
            $args->offsetGet(offset: 'costEstimationEnabled'),
            $args->offsetGet(offset: 'body'),
            $args->offsetGet(offset: 'bodyUsingJoditWysiwyg'),
        ];

        $evaluationForm = null;
        $favourableStatus = null;
        $chosenSelectionStepStatus = null;
        $unfavourablesStatuses = [];
        $moveToSelectionStep = null;

        $proposalForm = $this->getProposalForm(proposalFormId: $proposalFormId);

        if (
            !($analysisStep = $this->abstractStepRepository->find(
                id: GlobalId::fromGlobalId(globalId: $analysisStepId)['id']
            ))
            && !($analysisStep instanceof CollectStep || $analysisStep instanceof SelectionStep)
        ) {
            throw new UserError(message: 'The analysis step is not an instance of a CollectStep or a SelectionStep.');
        }

        if (!($analysisConfiguration = $proposalForm->getAnalysisConfiguration())) {
            $analysisConfiguration = new AnalysisConfiguration();
        }

        if ($favourableStatusId) {
            /** @var Status $favourableStatus */
            $favourableStatus = $this->statusRepository->find(id: $favourableStatusId);
        }

        if (!empty($unfavourableStatusesIds)) {
            $unfavourablesStatuses = $this->statusRepository->findBy(criteria: [
                'id' => $unfavourableStatusesIds,
            ]);
        }

        /** @var Questionnaire $evaluationForm */
        if (
            $evaluationFormId
            && !($evaluationForm = $this->questionnaireRepository->find(
                id: GlobalId::fromGlobalId(globalId: $evaluationFormId)['id']
            ))
        ) {
            throw new UserError(message: 'This evaluation form does not exist.');
        }

        if ($moveToSelectionStepId) {
            /** @var SelectionStep $moveToSelectionStep */
            $moveToSelectionStep = $this->selectionStepRepository->find(
                id: GlobalId::fromGlobalId(globalId: $moveToSelectionStepId)['id']
            );

            if ($selectionStepStatusId && $moveToSelectionStep) {
                $selectionStepStatuses = $moveToSelectionStep->getStatuses();

                /** @var Status $selectionStepStatus */
                foreach ($selectionStepStatuses as $selectionStepStatus) {
                    if ($selectionStepStatus->getId() === $selectionStepStatusId) {
                        $chosenSelectionStepStatus = $selectionStepStatus;
                    }
                }
            }
        }

        $this->handleEvaluationFormType(analysisConfiguration: $analysisConfiguration, newEvaluationForm: $evaluationForm);

        $analysisConfiguration
            ->setProposalForm(proposalForm: $proposalForm)
            ->setEvaluationForm(evaluationForm: $evaluationForm)
            ->setAnalysisStep(analysisStep: $analysisStep)
            ->setEffectiveDateAndProcessed(effectiveDate: $effectiveDate ? new \DateTime(datetime: $effectiveDate) : null)
            ->setFavourableStatus(favourableStatus: $favourableStatus)
            ->setUnfavourablesStatuses(unfavourablesStatuses: $unfavourablesStatuses)
            ->setMoveToSelectionStep(moveToSelectionStep: $moveToSelectionStep)
            ->setSelectionStepStatus(selectionStepStatus: $chosenSelectionStepStatus)
            ->setCostEstimationEnabled(costEstimationEnabled: $costEstimationEnabled)
            ->setBody(body: $body ?? '')
            ->setBodyUsingJoditWysiwyg(bodyUsingJoditWysiwyg: $bodyUsingJoditWysiwyg ?? false)
        ;

        try {
            $this->entityManager->persist($analysisConfiguration);
            $this->entityManager->flush();
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $exception->getMessage());

            throw $exception;
        }

        return compact(var_name: 'analysisConfiguration');
    }

    public function isGranted(string $proposalFormId): bool
    {
        $proposalForm = $this->getProposalForm(proposalFormId: $proposalFormId);

        return $this->authorizationChecker->isGranted(ProposalFormVoter::EDIT, $proposalForm);
    }

    private function getProposalForm(string $proposalFormId): ProposalForm
    {
        $proposalForm = $this->proposalFormRepository->find(id: $proposalFormId);
        if (!$proposalForm) {
            throw new UserError(message: 'This proposalForm does not exist.');
        }

        return $proposalForm;
    }

    private function handleEvaluationFormType(AnalysisConfiguration $analysisConfiguration, ?Questionnaire $newEvaluationForm): void
    {
        $currentEvaluationForm = $analysisConfiguration->getEvaluationForm();

        if ($currentEvaluationForm) {
            $currentEvaluationForm->setType(type: QuestionnaireType::QUESTIONNAIRE);
        }

        if ($newEvaluationForm) {
            $newEvaluationForm->setType(type: QuestionnaireType::QUESTIONNAIRE_ANALYSIS);
        }
    }
}
