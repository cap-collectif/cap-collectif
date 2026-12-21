<?php

namespace Capco\AppBundle\GraphQL\Mutation\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class ApplyProposalStatusMutation extends AbstractProposalStepMutation implements MutationInterface
{
    use MutationTrait;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $user): array
    {
        $this->formatInput(input: $args);

        try {
            $status = $this->getStatus(id: $args->offsetGet(offset: 'statusId'), user: $user);
            $proposals = $this->getProposals(ids: $args->offsetGet(offset: 'proposalIds'), user: $user);
            $this->applyStatusToSeveralProposals(proposals: $proposals, status: $status);
        } catch (UserError $userError) {
            return ['error' => $userError->getMessage()];
        }

        return [
            'proposals' => $this->getConnection(proposals: $proposals, args: $args),
            'status' => $status,
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function isGrantedStatus(array $input, ?User $viewer, string $accessType): bool
    {
        $statusId = $input['statusId'];
        if ($statusId) {
            $status = $this->entityManager->getRepository(Status::class)->find(id: $statusId);
            if (
                null === $status
                || !$this->authorizationChecker->isGranted(
                    $accessType,
                    $status->getStep()->getProject()
                )
            ) {
                return false;
            }
        }

        return $this->isGrantedStatusCheckProposals(proposalsId: $input['proposalIds'], viewer: $viewer, accessType: $accessType);
    }

    private function isGrantedStatusCheckProposals(
        array $proposalsId,
        ?User $viewer,
        string $accessType
    ): bool {
        foreach ($this->getProposals(ids: $proposalsId, user: $viewer) as $proposal) {
            if (!$this->authorizationChecker->isGranted($accessType, $proposal)) {
                return false;
            }
        }

        return true;
    }

    private function applyStatusToSeveralProposals(array &$proposals, ?Status $status): void
    {
        $changedProposals = [];
        foreach ($proposals as $proposal) {
            if ($this->applyStatusToOneProposal(proposal: $proposal, status: $status)) {
                $changedProposals[] = $proposal;
            }
        }
        $this->entityManager->flush();
        $this->publish(proposals: $changedProposals);
    }

    private function applyStatusToOneProposal(Proposal $proposal, ?Status $status): bool
    {
        $hasChangedCollectStep = $this->applyStatusToCollectStep(proposal: $proposal, status: $status);
        $hasChangedSelectionStep = $this->applyStatusToSelectionSteps(proposal: $proposal, status: $status);

        return $hasChangedCollectStep || $hasChangedSelectionStep;
    }

    private function applyStatusToCollectStep(Proposal $proposal, ?Status $status): bool
    {
        if (null === $status || $status->getStep()->isCollectStep()) {
            $proposal->setStatus(status: $status);

            return true;
        }

        return false;
    }

    private function applyStatusToSelectionSteps(Proposal $proposal, ?Status $status): bool
    {
        $hasChanged = false;
        if (null === $status || $status->getStep()->isSelectionStep()) {
            foreach ($proposal->getSelections() as $selection) {
                $hasChanged = $this->applyStatusToSelection(selection: $selection, status: $status);
            }
        }

        return $hasChanged;
    }

    private function applyStatusToSelection(Selection $selection, ?Status $status): bool
    {
        if (
            (null === $status || $status->getStep() === $selection->getStep())
            && $selection->getStatus() !== $status
        ) {
            $selection->setStatus(status: $status);
            $this->entityManager->persist($selection);

            return true;
        }

        return false;
    }
}
