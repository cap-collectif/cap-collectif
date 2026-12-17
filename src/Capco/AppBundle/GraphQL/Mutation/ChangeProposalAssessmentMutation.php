<?php

namespace Capco\AppBundle\GraphQL\Mutation;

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

        if (($estimatedCost ?? 0) < 0) {
            return [
                'assessment' => null,
                'errorCode' => ProposalStatementErrorCode::INVALID_FORM,
            ];
        }

        try {
            return $this->entityManager->transactional(func: function () use ($proposal, $viewer, $body, $officialResponse, $estimatedCost): array {
                $this->proposalRepository->lockForAssessmentUpdate(proposal: $proposal);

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

                $proposalAssessment = $proposal->getAssessment() ?? new ProposalAssessment(proposal: $proposal);
                if (ProposalStatementState::IN_PROGRESS !== $proposalAssessment->getState()) {
                    return [
                        'assessment' => null,
                        'errorCode' => ProposalStatementErrorCode::INVALID_FORM,
                    ];
                }

                $proposalAssessment
                    ->setUpdatedBy(updatedBy: $viewer)
                    ->setBody(body: $body)
                    ->setOfficialResponse(officialResponse: $officialResponse)
                    ->setEstimatedCost(estimatedCost: $estimatedCost)
                ;

                $this->entityManager->persist($proposalAssessment);

                return ['assessment' => $proposalAssessment, 'errorCode' => null];
            });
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
    }
}
