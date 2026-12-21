<?php

namespace Capco\AppBundle\Mailer\Message\Questionnaire;

use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;

final class QuestionnaireReplyAnonymousDeleteAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'email.notification.anon.questionnaire.reply.subject.delete';
    public const TEMPLATE = '@CapcoMail/notifyQuestionnaireReply.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $arrayReply
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(array $arrayReply, array $params): array
    {
        return [
            'projectTitle' => self::escape(string: $arrayReply['project_title']),
            'siteName' => self::escape(string: $params['siteName']),
            'date' => $params['date'],
            'time' => $params['time'],
            'questionnaireStepTitle' => $arrayReply['questionnaire_step_title'],
            'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_DELETE_STATE,
            'configUrl' => $params['configURL'],
            'baseUrl' => $params['baseURL'],
            'isAnonReply' => true,
        ];
    }

    /**
     * @param array<string, mixed> $arrayReply
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, string>
     */
    public static function getMySubjectVars(array $arrayReply, array $params): array
    {
        return [
            '{questionnaireStepTitle}' => self::escape(string: $arrayReply['questionnaire_step_title']),
        ];
    }
}
