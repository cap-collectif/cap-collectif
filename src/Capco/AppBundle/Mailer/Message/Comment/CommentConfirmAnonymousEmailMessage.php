<?php

namespace Capco\AppBundle\Mailer\Message\Comment;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class CommentConfirmAnonymousEmailMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.comment.confirm_anonymous_email.subject';
    public const TEMPLATE = '@CapcoMail/Comment/confirmAnonymousEmail.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Comment $comment, array $params): array
    {
        return [
            'proposalName' => self::escape(string: $comment->getRelatedObject()->getTitle()),
            'confirmAddressLink' => $params['confirmAddressLink'],
            'organizationName' => $params['organizationName'],
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{}
     */
    public static function getMySubjectVars(Comment $comment, array $params): array
    {
        return [];
    }
}
