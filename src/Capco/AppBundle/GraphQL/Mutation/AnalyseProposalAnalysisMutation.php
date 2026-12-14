<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Enum\ProposalStatementErrorCode;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\Form\ProposalAnalysisType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ProposalAnalysisRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AnalyseProposalAnalysisMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProposalAnalysisRepository $analysisRepository,
        private readonly LoggerInterface $logger,
        private readonly ResponsesFormatter $responsesFormatter,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Argument $args, $viewer)
    {
        $this->formatInput(input: $args);
        $this->preventNullableViewer(viewer: $viewer);

        [$proposalId, $decision, $responses] = [
            $args->offsetGet(offset: 'proposalId'),
            $args->offsetGet(offset: 'decision'),
            $args->offsetGet(offset: 'responses'),
        ];

        $proposalId = GlobalId::fromGlobalId(globalId: $proposalId)['id'];

        /** @var Proposal $proposal */
        $proposal = $this->proposalRepository->find(id: $proposalId);
        if (!$proposal) {
            return [
                'analysis' => null,
                'errorCode' => ProposalStatementErrorCode::NON_EXISTING_PROPOSAL,
            ];
        }

        if (
            !$this->authorizationChecker->isGranted(
                ProposalAnalysisRelatedVoter::ANALYSE,
                $proposal
            )
        ) {
            return [
                'analysis' => null,
                'errorCode' => ProposalStatementErrorCode::NOT_ASSIGNED_PROPOSAL,
            ];
        }

        if (
            ($proposalDecision = $proposal->getDecision())
            && ProposalStatementState::DONE === $proposalDecision->getState()
        ) {
            return [
                'analysis' => null,
                'errorCode' => ProposalStatementErrorCode::DECISION_ALREADY_GIVEN,
            ];
        }

        if (
            !($proposalAnalysis = $this->analysisRepository->findOneBy(criteria: [
                'proposal' => $proposal,
                'updatedBy' => $viewer,
            ]))
        ) {
            $proposalAnalysis = new ProposalAnalysis();
            $proposal->addAnalysis(proposalAnalysis: $proposalAnalysis);
        }

        $oldState = $proposalAnalysis->getState();

        $proposalAnalysis
            ->setUpdatedBy($viewer)
            ->setProposal($proposal)
            ->setState($decision)
        ;

        // Handle responses
        $responses = $this->responsesFormatter->format(responses: $responses);
        $form = $this->formFactory->create(type: ProposalAnalysisType::class, data: $proposalAnalysis, options: [
            'is_draft' => false,
        ]);
        $form->submit(submittedData: compact(var_name: 'responses'), clearMissing: false);

        if (!$form->isValid() && $this->handleErrors(form: $form)) {
            return [
                'analysis' => null,
                'errorCode' => ProposalStatementErrorCode::INVALID_FORM,
            ];
        }

        try {
            $this->entityManager->persist($proposalAnalysis);
            $this->entityManager->flush();
        } catch (\Exception $exception) {
            $this->logger->alert(
                message: 'An error occurred when editing ProposalAnalysis with proposal id :'
                    . $proposalId
                    . '.'
                    . $exception->getMessage()
            );

            return [
                'analysis' => null,
                'errorCode' => ProposalStatementErrorCode::INTERNAL_ERROR,
            ];
        }

        $this->notifyIfDecision(oldState: $oldState, proposalAnalysis: $proposalAnalysis);

        return ['analysis' => $proposalAnalysis, 'errorCode' => null];
    }

    private function handleErrors(FormInterface $form): bool
    {
        $errors = [];
        foreach ($form->getErrors() as $error) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $error->getMessage());
            $this->logger->error(message: implode(separator: '', array: $form->getExtraData()));
            $errors[] = (string) $error->getMessage();
        }

        if (!empty($errors)) {
            return true;
        }

        return false;
    }

    private function notifyIfDecision(string $oldState, ProposalAnalysis $proposalAnalysis): void
    {
        $updateDate = $proposalAnalysis->getUpdatedAt();
        if (null === $updateDate) {
            $updateDate = new \DateTime();
        }

        $message = [
            'type' => 'analysis',
            'analysisId' => $proposalAnalysis->getId(),
            'proposalId' => $proposalAnalysis->getProposal()->getId(),
            'date' => $updateDate->format(format: 'Y-m-d H:i:s'),
        ];
        if (
            $proposalAnalysis->getState() !== $oldState
            && \in_array(needle: $proposalAnalysis->getState(), haystack: ProposalStatementState::getDecisionalTypes())
        ) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE,
                message: new Message(body: json_encode(value: $message))
            );
        }
    }
}
