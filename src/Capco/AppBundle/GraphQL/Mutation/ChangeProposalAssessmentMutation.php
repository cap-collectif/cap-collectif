<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAssessment;
use Capco\AppBundle\Entity\ProposalDecision;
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

class ChangeProposalAssessmentMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Argument $args, $viewer): array
    {
        $this->formatInput(input: $args);
        $this->preventNullableViewer(viewer: $viewer);

        [$proposalId, $body, $estimatedCost, $officialResponse] = [
            $args->offsetGet(offset: 'proposalId'),
            $args->offsetGet(offset: 'body'),
            $args->offsetGet(offset: 'estimatedCost'),
            $args->offsetGet(offset: 'officialResponse'),
        ];

        $proposalId = GlobalId::fromGlobalId(globalId: $proposalId)['id'];
        $proposal = $this->proposalRepository->find(id: $proposalId);

        if (!$proposal) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::NON_EXISTING_PROPOSAL,
            ];
        }

        /** @var Proposal $proposal */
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

        /** @var ProposalDecision $proposalDecision */
        if (
            ($proposalDecision = $proposal->getDecision())
            && ProposalStatementState::DONE === $proposalDecision->getState()
        ) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::DECISION_ALREADY_GIVEN,
            ];
        }

        $proposalAssessment = $proposal->getAssessment();
        if (null === $proposalAssessment) {
            $proposalAssessment = new ProposalAssessment(proposal: $proposal);
        }

        $oldState = $proposalAssessment->getState();

        $proposalAssessment
            ->setState(state: ProposalStatementState::IN_PROGRESS)
            ->setUpdatedBy(updatedBy: $viewer)
            ->setBody(body: $body)
            ->setOfficialResponse(officialResponse: $officialResponse)
            ->setEstimatedCost(estimatedCost: $estimatedCost)
        ;

        try {
            $this->entityManager->persist($proposalAssessment);
            $this->entityManager->flush();
        } catch (\Exception $exception) {
            $this->logger->alert(
                message: 'An error occurred when editing ProposalAssessment with proposal id :'
                    . $proposalId
                    . '.'
                    . $exception->getMessage()
            );

            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::INTERNAL_ERROR,
            ];
        }

        $this->notifyIfDecision(oldState: $oldState, proposalAssessment: $proposalAssessment);

        return [
            'assessment' => $proposalAssessment,
            'errorCode' => null,
        ];
    }

    private function notifyIfDecision(
        string $oldState,
        ProposalAssessment $proposalAssessment
    ): void {
        $message = [
            'type' => 'assessment',
            'proposalId' => $proposalAssessment->getProposal()->getId(),
            'date' => $proposalAssessment->getUpdatedAt()->format(format: 'Y-m-d H:i:s'),
        ];
        if (
            $proposalAssessment->getState() !== $oldState
            && \in_array(needle: $proposalAssessment->getState(), haystack: ProposalStatementState::getDecisionalTypes())
        ) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE,
                message: new Message(body: json_encode(value: $message))
            );
        }
    }
}
