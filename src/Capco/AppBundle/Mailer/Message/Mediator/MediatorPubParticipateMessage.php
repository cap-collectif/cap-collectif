<?php

namespace Capco\AppBundle\Mailer\Message\Mediator;

use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

class MediatorPubParticipateMessage extends AbstractExternalMessage
{
    final public const SUBJECT = 'notification.pub.participation.subject';
    final public const TEMPLATE = '@CapcoMail/Mediator/participationEmail.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Mediator $mediator, array $params): array
    {
        return [
            'projectName' => $params['projectName'],
            'siteName' => $params['siteName'],
            'participationUrl' => $params['participationUrl'],
            'baseUrl' => $params['baseURL'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(Mediator $mediator, array $params): array
    {
        return [
            'projectName' => $params['projectName'],
            'siteName' => $params['siteName'],
        ];
    }
}
