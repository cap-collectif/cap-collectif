<?php

namespace Capco\AppBundle\Mailer\Message\Questionnaire;

use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

final class QuestionnaireReplyAnonymousCreateConfirmMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'welcome-to-community';
    public const TEMPLATE = '@CapcoMail/Questionnaire/questionnaireReplyAnonymousCreateConfirm.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Reply $reply, array $params): array
    {
        return [
            'organizationName' => self::escape(string: $params['organizationName']),
            'baseUrl' => $params['baseURL'],
            'subscribeUrl' => $params['subscribeUrl'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, string>
     */
    public static function getMySubjectVars(Reply $reply, array $params): array
    {
        return [
            '{siteName}' => self::escape(string: $params['organizationName']),
        ];
    }
}
