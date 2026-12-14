<?php

namespace Capco\AppBundle\Mailer\Message\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class CommentUpdateAdminAnonymousMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.email.anonymous.comment.update.subject';
    public const TEMPLATE = 'notification.email.anonymous.comment.update.body';

    public static function getMyTemplateVars(Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $comment->getAuthorName()),
            'proposal' => self::escape(string: $comment->getRelatedObject()->getTitle()),
            'date' => $comment->getUpdatedAt()->format(format: 'd/m/Y'),
            'time' => $comment->getUpdatedAt()->format(format: 'H:i:s'),
            'comment' => self::escape(string: $comment->getBodyTextExcerpt()),
            'proposalUrl' => $params['commentURL'],
            'commentUrlBack' => $params['adminURL'],
            'objectType' => $params['objectType'],
        ];
    }

    public static function getMySubjectVars(Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $comment->getAuthorName()),
            'objectType' => $params['objectType'],
        ];
    }
}
