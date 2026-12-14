<?php

namespace Capco\AppBundle\Mailer\Message\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class CommentCreateAdminAnonymousMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.comment.create.subject';
    public const TEMPLATE = 'notification.comment.create.anonymous.body';

    public static function getMyTemplateVars(Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $comment->getAuthorName()),
            'proposal' => self::escape(
                string: $comment->getRelatedObject() ? $comment->getRelatedObject()->getTitle() : 'none'
            ),
            'date' => $comment->getCreatedAt()->format(format: 'd/m/Y'),
            'time' => $comment->getCreatedAt()->format(format: 'H:i:s'),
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
