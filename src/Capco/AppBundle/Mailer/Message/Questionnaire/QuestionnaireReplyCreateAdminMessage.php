<?php

namespace Capco\AppBundle\Mailer\Message\Questionnaire;

use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;

final class QuestionnaireReplyCreateAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'email.notification.questionnaire.reply.subject.create';
    public const TEMPLATE = '@CapcoMail/notifyQuestionnaireReply.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Reply $reply, array $params): array
    {
        return [
            'projectTitle' => self::escape(
                string: $reply
                    ->getStep()
                    ->getProject()
                    ->getTitle()
            ),
            'siteName' => self::escape(string: $params['siteName']),
            'date' => $params['date'],
            'time' => $params['time'],
            'authorName' => $reply->getAuthor() ? $reply->getAuthor()->getUsername() : '',
            'questionnaireStepTitle' => $reply->getStep() ? $reply->getStep()->getTitle() : '',
            'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_CREATE_STATE,
            'userUrl' => $params['userURL'],
            'configUrl' => $params['configURL'],
            'baseUrl' => $params['baseURL'],
            'isAnonReply' => false,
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
            '{authorName}' => self::escape(string: $reply->getAuthor()->getUsername()),
            '{questionnaireStepTitle}' => self::escape(string: $reply->getStep()->getTitle()),
        ];
    }
}
