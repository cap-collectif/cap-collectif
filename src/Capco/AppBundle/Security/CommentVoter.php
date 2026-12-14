<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Comment;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CommentVoter extends Voter
{
    final public const DELETE = 'delete';

    protected function supports($attribute, $subject): bool
    {
        if (!\in_array(needle: $attribute, haystack: [self::DELETE])) {
            return false;
        }

        if (!$subject instanceof Comment) {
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

        $comment = $subject;

        return match ($attribute) {
            self::DELETE => $this->canDelete(comment: $comment, viewer: $viewer),
            default => throw new \LogicException(message: 'This code should not be reached!'),
        };
    }

    private function canDelete(Comment $comment, User $viewer): bool
    {
        return $comment->getAuthor() === $viewer || $viewer->isAdmin();
    }
}
