<?php

namespace Capco\AppBundle\Mailer\Message\User;

use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\UserBundle\Entity\User;

final class UserRegistrationConfirmationMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'email-subject-registration-confirmation';
    public const TEMPLATE = '@CapcoMail/createAccountMessage.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(User $user, array $params): array
    {
        return [
            'username' => $user->getUsername(),
            'siteName' => $params['siteName'],
            'businessName' => 'Cap Collectif',
            'profileUrl' => $params['profileURL'],
            'confirmationUrl' => $params['confirmationURL'],
            'baseUrl' => $params['baseURL'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, null|string>
     */
    public static function getMySubjectVars(User $user, array $params): array
    {
        return [
            '{username}' => $user->getUsername(),
        ];
    }
}
