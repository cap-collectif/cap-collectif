<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Interfaces\DebateArgumentInterface;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class DebateArgumentVoter extends Voter
{
    final public const UPDATE = 'update';
    final public const DELETE = 'delete';
    final public const PARTICIPATE = 'participate';

    protected function supports($attribute, $subject)
    {
        if ($subject instanceof DebateArgument) {
            return \in_array(needle: $attribute, haystack: [self::UPDATE, self::DELETE, self::PARTICIPATE]);
        }
        if ($subject instanceof DebateAnonymousArgument) {
            return \in_array(needle: $attribute, haystack: [self::PARTICIPATE]);
        }

        return false;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token)
    {
        $viewer = $token->getUser();

        if (!$viewer instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::DELETE => $this->canDelete(debateArgument: $subject, viewer: $viewer),
            self::UPDATE => $this->canUpdate(debateArgument: $subject, viewer: $viewer),
            self::PARTICIPATE => self::canParticipate(debateArgument: $subject, viewer: $viewer),
            default => false,
        };
    }

    private function canUpdate(DebateArgument $debateArgument, User $viewer): bool
    {
        return $debateArgument->getAuthor() === $viewer;
    }

    private function canDelete(DebateArgument $debateArgument, User $viewer): bool
    {
        return $viewer->isAdmin() || $debateArgument->getAuthor() === $viewer;
    }

    private static function canParticipate(
        DebateArgumentInterface $debateArgument,
        User $viewer
    ): bool {
        return $debateArgument->getDebate()->viewerCanParticipate($viewer);
    }
}
