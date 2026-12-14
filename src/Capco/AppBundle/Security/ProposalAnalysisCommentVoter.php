<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Entity\ProposalAnalysisComment;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ProposalAnalysisCommentVoter extends Voter
{
    final public const CREATE = 'create';

    protected function supports($attribute, $subject): bool
    {
        if (
            !\in_array(needle: $attribute, haystack: [
                self::CREATE,
            ])
        ) {
            return false;
        }

        if (!$subject instanceof ProposalAnalysisComment) {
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

        return match ($attribute) {
            self::CREATE => $this->canCreate(proposalAnalysisComment: $subject, viewer: $viewer),
            default => throw new \LogicException(message: 'This code should not be reached!'),
        };
    }

    private function canCreate(ProposalAnalysisComment $proposalAnalysisComment, User $viewer): bool
    {
        $proposalAnalysis = $proposalAnalysisComment->getProposalAnalysis();
        $concernedUsers = $proposalAnalysis->getConcernedUsers()->toArray();

        return \in_array(needle: $viewer, haystack: $concernedUsers);
    }
}
