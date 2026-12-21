<?php

namespace Capco\AppBundle\Mailer\Message\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Enum\ProposalFormObjectType;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class CommentDeleteAdminAnonymousMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.email.anonymous.comment.delete.subject';
    public const TEMPLATE = 'notification.email.anonymous.comment.delete.body';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(?Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $params['comment']['username']),
            'proposal' => self::escape(string: $params['comment']['proposal']),
            'comment' => self::escape(string: $params['comment']['body']),
            'proposalUrl' => $params['proposalURL'],
            'objectType' => $params['comment']['objectType'] ?? ProposalFormObjectType::PROPOSAL,
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(?Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $params['comment']['username']),
            'objectType' => $params['comment']['objectType'] ?? ProposalFormObjectType::PROPOSAL,
        ];
    }
}
