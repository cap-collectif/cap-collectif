<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class DebateOpinionVoter extends Voter
{
    final public const CREATE = 'create';
    final public const EDIT = 'edit';
    final public const DELETE = 'delete';

    protected function supports($attribute, $subject): bool
    {
        if (!\in_array(needle: $attribute, haystack: [self::CREATE, self::EDIT, self::DELETE])) {
            return false;
        }

        if (!$subject instanceof DebateOpinion) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token): bool
    {
        $viewer = $token->getUser();

        if (!$viewer instanceof User) {
            return false;
        }

        /** @var DebateOpinion $debateOpinion */
        $debateOpinion = $subject;

        return match ($attribute) {
            self::CREATE => $this->canCreate(viewer: $viewer),
            self::EDIT => $this->canEdit(debateOpinion: $debateOpinion, viewer: $viewer),
            self::DELETE => $this->canDelete(debateOpinion: $debateOpinion, viewer: $viewer),
            default => false,
        };
    }

    private function canCreate(User $viewer): bool
    {
        return $viewer->isProjectAdmin();
    }

    private function canEdit(DebateOpinion $debateOpinion, User $viewer): bool
    {
        return $this->canDelete(debateOpinion: $debateOpinion, viewer: $viewer);
    }

    private function canDelete(DebateOpinion $debateOpinion, User $viewer): bool
    {
        $owner = $debateOpinion
            ->getDebate()
            ->getProject()
            ->getOwner()
        ;

        if ($viewer->isAdmin()) {
            return true;
        }

        if ($owner === $viewer) {
            return true;
        }

        if ($debateOpinion->getAuthor() === $viewer) {
            return true;
        }

        return false;
    }
}
