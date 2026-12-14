<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Reply;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class ReplyVoter extends AbstractOwnerableVoter
{
    final public const DELETE_REPLY = 'DELETE_REPLY';

    protected function supports($attribute, $subject): bool
    {
        if (!\in_array(needle: $attribute, haystack: [self::DELETE_REPLY])) {
            return false;
        }

        if (!$subject instanceof Reply) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token): bool
    {
        $viewer = $token->getUser();

        if (!$viewer instanceof User) {
            $viewer = null;
        }

        /** @var Reply $reply */
        $reply = $subject;

        return match ($attribute) {
            self::DELETE_REPLY => $this->canDeleteReply(reply: $reply, viewer: $viewer),
            default => throw new \LogicException(message: 'This code should not be reached!'),
        };
    }

    private function canDeleteReply(Reply $reply, ?User $viewer): bool
    {
        if (!$viewer) {
            return false;
        }

        if ($viewer->isAdmin()) {
            return true;
        }

        if ($reply->isViewerProjectOwner(viewer: $viewer)) {
            return true;
        }

        if ($reply->getAuthor() === $viewer) {
            return true;
        }

        return self::isAdminOrOwnerOrMember(ownerable: $reply->getQuestionnaire(), viewer: $viewer);
    }
}
