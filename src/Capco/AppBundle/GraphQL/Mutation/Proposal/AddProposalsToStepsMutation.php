<?php

namespace Capco\AppBundle\GraphQL\Mutation\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class AddProposalsToStepsMutation extends AbstractProposalStepMutation implements MutationInterface
{
    use MutationTrait;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $user): array
    {
        $this->formatInput(input: $args);
        $error = null;
        $proposals = [];
        $steps = [];
        $this->project = null;

        try {
            $proposals = $this->getProposals(ids: $args->offsetGet(offset: 'proposalIds'), user: $user);
            $steps = $this->getSteps(ids: $args->offsetGet(offset: 'stepIds'), user: $user);
            $this->addStepsToProposals(steps: $steps, proposals: $proposals);
        } catch (UserError $userError) {
            $error = $userError->getMessage();
        }

        return [
            'proposals' => $this->getConnection(proposals: $proposals, args: $args),
            'error' => $error,
            'steps' => $steps,
        ];
    }

    private function addStepsToProposals(array $steps, array $proposals): void
    {
        $changedProposals = [];
        $updateStatusProposals = [];
        foreach ($proposals as $proposal) {
            $oldStatus = $proposal->getStatus();
            foreach ($steps as $step) {
                if ($this->addOneStepToOneProposal(step: $step, proposal: $proposal)) {
                    $changedProposals[] = $proposal;
                    if ($proposal->getStatus() !== $oldStatus) {
                        $updateStatusProposals[] = $proposal;
                    }
                }
            }
        }

        $this->entityManager->flush();
        $this->updateStatusPublish(proposals: $updateStatusProposals);
        $this->reindexProposals(proposals: $changedProposals);
    }

    private function addOneStepToOneProposal(SelectionStep $step, Proposal $proposal): bool
    {
        if ($this->getSelection(proposal: $proposal, step: $step)) {
            return false;
        }

        $selection = new Selection();
        $selection->setSelectionStep(selectionStep: $step);
        $selection->setStatus(status: $step->getDefaultStatus());
        $proposal->addSelection(selection: $selection);

        $this->entityManager->persist($selection);

        return true;
    }
}
