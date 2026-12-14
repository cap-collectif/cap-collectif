<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateVotesVisibilityMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ParticipantHelper $participantHelper
    ) {}

    /**
     * @return array<string, array<int, object>>
     */
    public function __invoke(Argument $input, ?User $viewer = null): array
    {
        $this->formatInput(input: $input);

        $stepId = $input->offsetGet(offset: 'stepId');
        $anonymous = $input->offsetGet(offset: 'anonymous');
        $participantToken = $input->offsetGet(offset: 'participantToken');

        $step = $this->getStep(stepId: $stepId);

        if ($step->isClosed()) {
            throw new UserError(message: 'Can not update votes because given step is closed');
        }

        if (!$viewer && !$participantToken) {
            throw new UserError(message: 'Must be logged in or given a participant token');
        }

        $participant = null;
        if (!$viewer && $participantToken) {
            try {
                $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
            } catch (\Exception $e) {
                throw new UserError(message: $e->getMessage());
            }
        }

        $params = $viewer ? ['user' => $viewer] : ['participant' => $participant];

        /** * @var ProposalSelectionVote[] $votes  */
        $votes = $this->proposalSelectionVoteRepository->findBy(criteria: [...$params, 'selectionStep' => $step]);

        if (empty($votes)) {
            return ['votes' => $votes];
        }

        foreach ($votes as $vote) {
            $vote->setPrivate($anonymous);
        }

        $this->em->flush();

        return ['votes' => $votes];
    }

    private function getStep(string $stepId): SelectionStep
    {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId);

        if (!$step instanceof SelectionStep) {
            throw new UserError(message: 'Given step must be of type SelectionStep');
        }

        return $step;
    }
}
