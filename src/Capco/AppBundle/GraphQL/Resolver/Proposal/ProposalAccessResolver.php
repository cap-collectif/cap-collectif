<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalAccessResolver implements QueryInterface
{
    public function __construct(private readonly ParticipantHelper $participantHelper) {}

    /**
     * @return array{canEdit: bool, canDelete: bool}
     */
    public function __invoke(Proposal $proposal, Argument $args, ?User $viewer = null): array
    {
        if ($proposal->isDeleted()) {
            return ['canEdit' => false, 'canDelete' => false];
        }

        // Check authenticated user access
        if ($viewer) {
            if ($viewer->isSuperAdmin()) {
                return [
                    'canEdit' => true,
                    'canDelete' => true,
                ];
            }

            $asAdmin = $args['asAdmin'] ?? false;
            if ($viewer->isAdmin() && ($asAdmin || $proposal->getAuthor() !== $viewer)) {
                return [
                    'canEdit' => true,
                    'canDelete' => $asAdmin && !$proposal->isWaitingForPriorModeration(),
                ];
            }

            // Organization owner has full access
            if ($viewer->getOrganization() && $proposal->getProposalForm()->getOwner() === $viewer->getOrganization()) {
                return [
                    'canEdit' => true,
                    'canDelete' => false,
                ];
            }

            // Author access with step restrictions
            if ($proposal->getAuthor() === $viewer) {
                $access = $this->resolveAuthorRestrictions(proposal: $proposal);
                $access['canEdit'] = $viewer->isAdmin() || $access['canEdit'];

                return $access;
            }
        }

        // Check participant token access
        $participantTokenInput = $args['participantToken'] ?? null;
        $emailTokenInput = $args['emailToken'] ?? null;

        $emailToken = $proposal->getEmailToken();

        $participant = null;
        if ($participantTokenInput) {
            try {
                $participant = $this->participantHelper->getParticipantByToken(token: $participantTokenInput);
            } catch (ParticipantNotFoundException) {
            }
        }

        $participantIsAuthor = $participant && $participant === $proposal->getParticipant();
        $isValidEmailToken = $emailTokenInput && $emailTokenInput === $emailToken;

        $hasWriteAccess = $participantIsAuthor || $isValidEmailToken;

        return $hasWriteAccess
            ? $this->resolveAuthorRestrictions(proposal: $proposal)
            : ['canEdit' => false, 'canDelete' => false];
    }

    /**
     * @return array{canEdit: bool, canDelete: bool}
     */
    private function resolveAuthorRestrictions(Proposal $proposal): array
    {
        $step = $proposal->getStep();

        if ($step && !$step->isOpen()) {
            return ['canEdit' => $proposal->isInRevision(), 'canDelete' => false];
        }

        $hasExpiredRevision = $proposal->getRevisions()->exists(
            p: static fn (int $key, ProposalRevision $revision): bool => $revision->isExpired()
        );
        $canRespond = !$hasExpiredRevision || $proposal->isInRevision();

        if (
            $proposal->isWaitingForPriorModeration()
            && ProposalPublicationStatus::MODERATED === $proposal->getPublicationStatus()
            && !$proposal->isArchived()
        ) {
            return ['canEdit' => $canRespond, 'canDelete' => !($step?->getPreventProposalDelete() ?? true)];
        }

        if (
            $proposal->requiresPriorModeration()
            && ProposalPublicationStatus::PUBLISHED === $proposal->getPublicationStatus()
        ) {
            return [
                'canEdit' => false,
                'canDelete' => $proposal->isDraft() || !$step->getPreventProposalDelete(),
            ];
        }

        return [
            'canEdit' => $canRespond && ($proposal->isDraft() || !$step->getPreventProposalEdit()),
            'canDelete' => $proposal->isDraft() || !$step->getPreventProposalDelete(),
        ];
    }
}
