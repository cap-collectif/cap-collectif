<?php

namespace Capco\AppBundle\Mailer\Message\User;

use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\UserBundle\Entity\User;

final class UserNewPasswordConfirmationMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'email.notification.password.change.subject';
    public const TEMPLATE = '@CapcoMail/confirmPasswordChange.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(User $user, array $params): array
    {
        return [
            'user' => $user,
            'date' => $params['date'],
            'time' => $params['date']->format('H:i:s'),
            'siteName' => $params['siteName'],
            'baseUrl' => $params['baseURL'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{}
     */
    public static function getMySubjectVars(User $user, array $params): array
    {
        return [];
    }
}
