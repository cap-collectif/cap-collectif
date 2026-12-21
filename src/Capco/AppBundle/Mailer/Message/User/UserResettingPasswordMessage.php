<?php

namespace Capco\AppBundle\Mailer\Message\User;

use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\UserBundle\Entity\User;

final class UserResettingPasswordMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'resetting.email.subject';
    public const TEMPLATE = 'email-content-resetting-password';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(User $user, array $params): array
    {
        return [
            '{username}' => $user->getUsername(),
            '{confirmationUrl}' => $params['confirmationURL'],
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
