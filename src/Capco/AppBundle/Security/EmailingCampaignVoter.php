<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class EmailingCampaignVoter extends AbstractOwnerableVoter
{
    final public const CREATE = 'CREATE';
    final public const VIEW = 'view';
    final public const EDIT = 'edit';
    final public const DELETE = 'delete';
    final public const SEND = 'send';
    final public const TEST = 'test';
    final public const CANCEL = 'cancel';

    /**
     * Same rule as the VIEW attribute, for callers that resolve a campaign without going through the security
     * token (e.g. the GraphQL `node` field).
     */
    public static function viewerCanView(EmailingCampaign $emailingCampaign, ?User $viewer): bool
    {
        return $viewer instanceof User && self::canView(ownerable: $emailingCampaign, viewer: $viewer);
    }

    protected function supports($attribute, $subject): bool
    {
        return \in_array(needle: $attribute, haystack: [
            self::CREATE,
            self::VIEW,
            self::EDIT,
            self::DELETE,
            self::SEND,
            self::TEST,
            self::CANCEL,
        ]) && $subject instanceof EmailingCampaign;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token): bool
    {
        $viewer = $token->getUser();

        if (!$viewer instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::CREATE => self::canCreate(viewer: $viewer),
            self::VIEW => self::canView(ownerable: $subject, viewer: $viewer),
            self::EDIT => self::canEdit(ownerable: $subject, viewer: $viewer),
            self::DELETE => self::canDelete(ownerable: $subject, viewer: $viewer),
            self::SEND => self::canSend(subject: $subject, viewer: $viewer),
            self::TEST => self::canTest(subject: $subject, viewer: $viewer),
            self::CANCEL => self::canCancel(subject: $subject, viewer: $viewer),
            default => false,
        };
    }

    private static function canSend($subject, $viewer): bool
    {
        return self::canEdit(ownerable: $subject, viewer: $viewer);
    }

    private static function canTest($subject, $viewer): bool
    {
        return self::canEdit(ownerable: $subject, viewer: $viewer);
    }

    private static function canCancel($subject, $viewer): bool
    {
        return self::canEdit(ownerable: $subject, viewer: $viewer);
    }
}
