<?php

namespace Capco\AppBundle\Mailer\Message\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class CommentUpdateAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.comment.update.subject';
    public const TEMPLATE = 'notification.comment.update.body';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Comment $comment, array $params): array
    {
        return [
            'userUrl' => $params['authorURL'],
            'username' => self::escape(string: $comment->getAuthor()->getDisplayName()),
            'proposal' => self::escape(string: $comment->getRelatedObject()->getTitle()),
            'date' => $comment->getUpdatedAt()->format(format: 'd/m/Y'),
            'time' => $comment->getUpdatedAt()->format(format: 'H:i:s'),
            'comment' => self::escape(string: $comment->getBodyTextExcerpt()),
            'proposalUrl' => $params['commentURL'],
            'commentUrlBack' => $params['adminURL'],
            'objectType' => $params['objectType'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(Comment $comment, array $params): array
    {
        return [
            'username' => self::escape(string: $comment->getAuthor()->getDisplayName()),
            'objectType' => $params['objectType'],
        ];
    }
}
