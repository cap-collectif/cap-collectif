<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAssessment;
use Capco\AppBundle\Enum\ProposalStatementErrorCode;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class EvaluateProposalAssessmentMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Argument $args, $viewer): array
    {
        $this->formatInput(input: $args);
        $this->preventNullableViewer(viewer: $viewer);

        [$proposalId, $decision, $body, $cost, $officialResponse] = [
            $args->offsetGet(offset: 'proposalId'),
            $args->offsetGet(offset: 'decision'),
            $args->offsetGet(offset: 'body'),
            $args->offsetGet(offset: 'estimatedCost'),
            $args->offsetGet(offset: 'officialResponse'),
        ];

        $proposalId = GlobalId::fromGlobalId(globalId: $proposalId)['id'];

        /** @var Proposal $proposal */
        $proposal = $this->proposalRepository->find(id: $proposalId);
        if (!$proposal) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::NON_EXISTING_PROPOSAL,
            ];
        }

        if (
            !$this->authorizationChecker->isGranted(
                ProposalAnalysisRelatedVoter::EVALUATE,
                $proposal
            )
        ) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::NOT_ASSIGNED_PROPOSAL,
            ];
        }

        if (($cost ?? 0) < 0) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::INVALID_FORM,
            ];
        }

        try {
            [$oldState, $proposalAssessment] = $this->entityManager->transactional(func: function () use ($proposal, $viewer, $cost, $body, $officialResponse, $decision): array {
                $this->proposalRepository->lockForAssessmentUpdate(proposal: $proposal);
                $proposalAssessment = $proposal->getAssessment() ?? new ProposalAssessment(proposal: $proposal);
                $oldState = $proposalAssessment->getState();

                $proposalAssessment
                    ->setEstimatedCost(estimatedCost: $cost)
                    ->setBody(body: $body)
                    ->setOfficialResponse(officialResponse: $officialResponse)
                    ->setState(state: $decision)
                    ->setUpdatedBy(updatedBy: $viewer)
                ;

                if (
                    null !== $proposal->getAnalyses()
                    && \in_array(
                        needle: $proposalAssessment->getState(),
                        haystack: ProposalStatementState::getDecisionalTypes(),
                        strict: true
                    )
                ) {
                    /** @var ProposalAnalysis $analysis */
                    foreach ($proposal->getAnalyses() as $analysis) {
                        if (ProposalStatementState::IN_PROGRESS === $analysis->getState()) {
                            $analysis->setState(state: ProposalStatementState::TOO_LATE);
                        }
                    }
                }

                $this->entityManager->persist($proposalAssessment);

                return [$oldState, $proposalAssessment];
            });
            $this->notifyIfDecision(oldState: $oldState, proposalAssessment: $proposalAssessment);
        } catch (\Exception $exception) {
            $this->logger->alert(
                message: 'An error occurred when evaluating ProposalAssessment with proposal id :'
                    . $proposalId
                    . '.'
                    . $exception->getMessage()
            );

            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::INTERNAL_ERROR,
            ];
        }

        return [
            'assessment' => $proposalAssessment,
            'errorCode' => null,
        ];
    }

    private function notifyIfDecision(
        string $oldState,
        ProposalAssessment $proposalAssessment
    ): void {
        $updateDate = $proposalAssessment->getUpdatedAt();
        if (null === $updateDate) {
            $updateDate = new \DateTime();
        }

        $message = [
            'type' => 'assessment',
            'proposalId' => $proposalAssessment->getProposal()->getId(),
            'date' => $updateDate->format(format: 'Y-m-d H:i:s'),
        ];
        if (
            $proposalAssessment->getState() != $oldState
            && \in_array(needle: $proposalAssessment->getState(), haystack: ProposalStatementState::getDecisionalTypes())
        ) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE,
                message: new Message(body: json_encode(value: $message))
            );
        }
    }
}
