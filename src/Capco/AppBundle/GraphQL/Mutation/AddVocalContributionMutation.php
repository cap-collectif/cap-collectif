<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class AddVocalContributionMutation implements MutationInterface
{
    public function __construct(
        private readonly VocalContributionRepository $vocalContributionRepository,
        private readonly ParticipantHelper $participantHelper,
        private readonly EntityManagerInterface $entityManager,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        private readonly ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver
    ) {}

    /**
     * @return array{contributionId: string, shouldTriggerParticipationWorkflow: bool, shouldTriggerConsentInternalCommunication: bool, completionStatus: string, participantToken: ?string}
     */
    public function __invoke(Argument $input, ?User $viewer = null): array
    {
        $values = $input->offsetGet(offset: 'input');
        $vocal = $this->getVocalContribution(globalId: $values['vocalId'] ?? null);
        $participant = $this->getParticipant(token: $values['participantToken'] ?? null, viewer: $viewer, vocal: $vocal);

        $this->assertCanUseVocal(vocal: $vocal, viewer: $viewer, participant: $participant);

        if ($viewer) {
            $vocal->setUser(user: $viewer);
        } else {
            $vocal->setParticipant(participant: $participant);
        }

        $meetsRequirements = $this->meetsRequirements(viewer: $viewer, participant: $participant);
        if ($meetsRequirements) {
            $vocal->setCompletedStatus();
            if (!$viewer) {
                $participant?->recordValidatedParticipation();
            }
        } else {
            $vocal->setMissingRequirementsStatus();
        }

        $this->entityManager->flush();

        return [
            'contributionId' => GlobalId::toGlobalId(type: 'VocalContribution', id: $vocal->getId()),
            'shouldTriggerParticipationWorkflow' => !$meetsRequirements,
            'shouldTriggerConsentInternalCommunication' => !($viewer ?? $participant)->isConsentInternalCommunication(),
            'completionStatus' => $vocal->getCompletionStatus(),
            'participantToken' => $participant?->getToken(),
        ];
    }

    private function getVocalContribution(?string $globalId): VocalContribution
    {
        $decoded = null !== $globalId ? GlobalId::fromGlobalId(globalId: $globalId) : [];
        if ('VocalContribution' !== ($decoded['type'] ?? null)) {
            throw new UserError(message: 'Invalid vocal contribution ID.');
        }

        $vocal = $this->vocalContributionRepository->find(id: $decoded['id']);
        if (!$vocal instanceof VocalContribution) {
            throw new UserError(message: 'Vocal contribution not found.');
        }

        if (Media::VOCAL_CONTRIBUTION_CONTEXT !== $vocal->getMedia()->getContext()) {
            throw new UserError(message: 'Invalid vocal contribution media.');
        }

        return $vocal;
    }

    private function getParticipant(?string $token, ?User $viewer, VocalContribution $vocal): ?Participant
    {
        if (null === $token && $vocal->getParticipant()) {
            if (!$viewer) {
                throw new UserError(message: 'A participant token is required.');
            }

            return null;
        }

        if (null !== $token) {
            try {
                return $this->participantHelper->getParticipantByToken(token: $token);
            } catch (ParticipantNotFoundException) {
                throw new UserError(message: 'Invalid participant token.');
            }
        }

        return $viewer ? null : $this->participantHelper->getOrCreateParticipant();
    }

    private function assertCanUseVocal(VocalContribution $vocal, ?User $viewer, ?Participant $participant): void
    {
        if (ContributionCompletionStatus::COMPLETED === $vocal->getCompletionStatus()) {
            throw new UserError(message: 'Vocal contribution is already submitted.');
        }

        if ($viewer) {
            if ($vocal->getUser() && $vocal->getUser() !== $viewer) {
                throw new UserError(message: 'Vocal contribution does not belong to this user.');
            }
            if ($vocal->getParticipant() && $participant !== $vocal->getParticipant()) {
                throw new UserError(message: 'Participant token does not match the vocal contribution.');
            }

            return;
        }

        if ($vocal->getUser() || !$participant || ($vocal->getParticipant() && $vocal->getParticipant() !== $participant)) {
            throw new UserError(message: 'Vocal contribution does not belong to this participant.');
        }
    }

    private function meetsRequirements(?User $viewer, ?Participant $participant): bool
    {
        $step = $this->collectStepRepository->findVocalContributionStep();
        if (null === $step) {
            throw new UserError(message: 'No vocal contribution step is configured.');
        }

        $args = new Argument(rawArguments: [
            'stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId()),
        ]);

        if ($viewer) {
            return $this->viewerIsMeetingRequirementsResolver->__invoke(args: $args, viewer: $viewer);
        }

        \assert(assertion: null !== $participant);

        return $this->participantIsMeetingRequirementsResolver->__invoke(participant: $participant, args: $args);
    }
}
