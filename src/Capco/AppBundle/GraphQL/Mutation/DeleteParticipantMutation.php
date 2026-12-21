<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\MediatorParticipantStep;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediatorParticipantStepRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class DeleteParticipantMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private GlobalIdResolver $globalIdResolver,
        private MediatorParticipantStepRepository $mediatorParticipantStepRepository,
        private ParticipantHelper $participantHelper
    ) {}

    /**
     * @return array<string, string>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $participantToken = $input->offsetGet(offset: 'participantToken');

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException $e) {
            throw new UserError(message: $e->getMessage());
        }

        $participantId = $participant->getId();

        $this->em->remove($participant);
        $this->em->flush();

        $base64ParticipantId = GlobalId::toGlobalId(type: 'Participant', id: $participantId);

        return ['deletedParticipantId' => $base64ParticipantId];
    }

    public function isGranted(string $mediatorId, string $participantToken, User $viewer): bool
    {
        $mediator = $this->getMediator(mediatorId: $mediatorId, viewer: $viewer);

        if ($mediator->getUser() !== $viewer) {
            return false;
        }

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException $e) {
            throw new UserError(message: $e->getMessage());
        }

        $mediatorParticipantStep = $this->mediatorParticipantStepRepository->findOneBy(criteria: ['mediator' => $mediator, 'participant' => $participant]);

        if (!$mediatorParticipantStep instanceof MediatorParticipantStep) {
            return false;
        }

        return true;
    }

    private function getMediator(string $mediatorId, User $viewer): Mediator
    {
        $mediator = $this->globalIdResolver->resolve(uuidOrGlobalId: $mediatorId, userOrAnon: $viewer);

        if (!$mediator instanceof Mediator) {
            throw new UserError(message: "No mediator found for id {$mediatorId}");
        }

        return $mediator;
    }
}
