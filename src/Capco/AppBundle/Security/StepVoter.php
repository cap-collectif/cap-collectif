<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Security;

class StepVoter extends AbstractOwnerableVoter
{
    final public const VIEW = 'view';
    final public const EDIT = 'edit';

    public function __construct(
        private readonly Security $security
    ) {}

    public static function view(AbstractStep $step, ?User $viewer = null): bool
    {
        $project = $step->getProject();

        if (!$viewer && $project->isPublic() && $step->getIsEnabled()) {
            return true;
        }

        if ($viewer && self::isAdminOrOwnerOrMember(ownerable: $project, viewer: $viewer)) {
            return true;
        }

        if (!$step->getIsEnabled()) {
            return false;
        }

        if ($project->isPublic()) {
            return true;
        }

        if (!$viewer) {
            return false;
        }

        if (ProjectVisibilityMode::VISIBILITY_CUSTOM === $project->getVisibility()) {
            $viewerGroups = $viewer->getUserGroups()->toArray();
            $allowedGroups = $project->getRestrictedViewerGroups()->toArray();
            foreach ($viewerGroups as $userGroup) {
                if (\in_array(needle: $userGroup->getGroup(), haystack: $allowedGroups)) {
                    return true;
                }
            }
        }

        $viewerVisibility = $project->getVisibilityForViewer(viewer: $viewer);

        return \in_array(needle: $project->getVisibility(), haystack: $viewerVisibility)
            && $project->getVisibility() < ProjectVisibilityMode::VISIBILITY_CUSTOM;
    }

    /**
     * @param string $attribute
     * @param mixed  $subject
     */
    protected function supports($attribute, $subject): bool
    {
        if (
            !\in_array(needle: $attribute, haystack: [
                self::VIEW,
                self::EDIT,
            ])
        ) {
            return false;
        }
        if (!$subject instanceof AbstractStep) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $subject, TokenInterface $token): bool
    {
        $viewer = $this->security->getUser();

        /** @var AbstractStep $step */
        $step = $subject;

        switch ($attribute) {
            case self::VIEW:
                return static::view(step: $step, viewer: $viewer);

            case self::EDIT:
                if (!$viewer instanceof User) {
                    return false;
                }

                return static::canEdit(ownerable: $step->getProject(), viewer: $viewer);

            default:
                return false;
        }
    }
}
