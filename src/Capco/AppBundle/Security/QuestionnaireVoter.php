<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class QuestionnaireVoter extends AbstractOwnerableVoter
{
    final public const CREATE = 'create';
    final public const VIEW = 'view';
    final public const EDIT = 'edit';
    final public const DELETE = 'delete';
    final public const EXPORT = 'export';

    protected function supports($attribute, $subject): bool
    {
        if (
            !\in_array(needle: $attribute, haystack: [
                self::CREATE,
                self::VIEW,
                self::EDIT,
                self::DELETE,
                self::EXPORT,
            ])
        ) {
            return false;
        }

        if (!$subject instanceof Questionnaire) {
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

        /** @var Questionnaire $questionnaire */
        $questionnaire = $subject;

        return match ($attribute) {
            self::CREATE => self::canCreate(viewer: $viewer),
            self::VIEW => self::canView(ownerable: $questionnaire, viewer: $viewer),
            self::EDIT => self::canEdit(ownerable: $questionnaire, viewer: $viewer),
            self::DELETE => self::canDelete(ownerable: $questionnaire, viewer: $viewer),
            self::EXPORT => self::canExport(questionnaire: $questionnaire, viewer: $viewer),
            default => false,
        };
    }

    private static function canExport(Questionnaire $questionnaire, User $viewer): bool
    {
        return self::isAdminOrOwnerOrMember(ownerable: $questionnaire, viewer: $viewer);
    }
}
