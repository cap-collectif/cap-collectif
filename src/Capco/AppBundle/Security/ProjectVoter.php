<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class ProjectVoter extends AbstractOwnerableVoter
{
    final public const VIEW = 'view';
    final public const CREATE = 'create';
    final public const EDIT = 'edit';
    final public const CHANGE_PRIOR_MODERATION = 'changePriorModeration';
    final public const DELETE = 'delete';
    final public const EXPORT = 'export';
    final public const CREATE_PROPOSAL_FROM_BO = 'createProposalFromBo';
    final public const DUPLICATE = 'duplicate';

    protected function supports($attribute, $subject): bool
    {
        if ($subject instanceof Project) {
            return \in_array(
                needle: $attribute,
                haystack: [
                    self::VIEW,
                    self::EDIT,
                    self::CHANGE_PRIOR_MODERATION,
                    self::CREATE,
                    self::DELETE,
                    self::EXPORT,
                    self::CREATE_PROPOSAL_FROM_BO,
                    self::DUPLICATE,
                ],
                strict: true
            );
        }

        return false;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token): bool
    {
        $viewer = $token->getUser();

        if (!$viewer instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => self::canView(ownerable: $subject, viewer: $viewer),
            self::EDIT => self::canEdit(ownerable: $subject, viewer: $viewer),
            self::CHANGE_PRIOR_MODERATION => $viewer->isAdmin()
                || ($viewer->isProjectAdmin() && $subject->getOwner() === $viewer)
                || ($subject->getOwner() instanceof Organization && $subject->getOwner()->isUserAdmin(user: $viewer)),
            self::CREATE => self::canCreate(viewer: $viewer),
            self::DELETE => self::canDelete(ownerable: $subject, viewer: $viewer),
            self::EXPORT => self::canDownloadExport(project: $subject, viewer: $viewer),
            self::CREATE_PROPOSAL_FROM_BO => self::canCreateProposalFromBo(project: $subject, viewer: $viewer),
            self::DUPLICATE => self::canDuplicate(project: $subject, viewer: $viewer),
            default => false,
        };
    }

    private static function canDownloadExport(Project $project, User $viewer): bool
    {
        return self::isAdminOrOwnerOrMember(ownerable: $project, viewer: $viewer);
    }

    private static function canCreateProposalFromBo(Project $project, User $viewer): bool
    {
        return self::isAdminOrOwnerOrMember(ownerable: $project, viewer: $viewer);
    }

    private static function canDuplicate(Project $project, User $viewer): bool
    {
        return self::isAdminOrOwnerOrMember(ownerable: $project, viewer: $viewer);
    }
}
