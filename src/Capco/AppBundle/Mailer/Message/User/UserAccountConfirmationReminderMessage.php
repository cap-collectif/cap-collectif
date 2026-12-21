<?php

namespace Capco\AppBundle\Mailer\Message\User;

use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\UserBundle\Entity\User;

final class UserAccountConfirmationReminderMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'email.alert_expire_user.subject';
    public const TEMPLATE = '@CapcoMail/remindUserAccountConfirmation.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array{}
     */
    public static function getMySubjectVars(User $user, array $params): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(User $user, array $params): array
    {
        return [
            'username' => $user->getUsername(),
            'emailAddress' => $user->getEmail(),
            'siteName' => $params['siteName'],
            'confirmationUrl' => $params['confirmationURL'],
            'organizationName' => 'Cap Collectif',
            'siteUrl' => $params['siteURL'],
            'baseUrl' => $params['baseURL'],
        ];
    }

    /**
     * @return array{username: string, siteName: string, emailAddress: string, confirmationUrl: string, user_locale: string, baseUrl: string, organizationName: string, siteUrl: string}
     */
    public static function mockData(): array
    {
        return [
            'username' => 'capcoUser',
            'siteName' => 'Capco',
            'emailAddress' => 'dev@cap-collectif.com',
            'confirmationUrl' => '/confirm',
            'user_locale' => 'fr_FR',
            'baseUrl' => 'capco.dev',
            'organizationName' => 'Capco',
            'siteUrl' => 'capco.dev',
        ];
    }
}
