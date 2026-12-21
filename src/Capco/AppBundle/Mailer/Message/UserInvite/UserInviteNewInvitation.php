<?php

namespace Capco\AppBundle\Mailer\Message\UserInvite;

use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

final class UserInviteNewInvitation extends AbstractExternalMessage
{
    public const SUBJECT = 'email-user-invitation-subject';
    public const TEMPLATE = '@CapcoMail/UserInvite/newInvitation.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array{}
     */
    public static function getMySubjectVars(UserInvite $invite, array $params): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(UserInvite $invite, array $params): array
    {
        return [
            'organizationName' => $params['organizationName'],
            'invitationUrl' => $params['invitationUrl'],
            'invitationMessage' => $params['invitationMessage'],
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'siteUrl' => $params['siteURL'],
        ];
    }

    /**
     * @return array{siteName: string, baseUrl: string, organizationName: string, siteUrl: string, invitationUrl: string, invitationMessage: string, user_locale: string}
     */
    public static function mockData(): array
    {
        return [
            'siteName' => 'Capco',
            'baseUrl' => 'capco.dev',
            'organizationName' => 'Capco',
            'siteUrl' => 'capco.dev',
            'invitationUrl' => '/invitation',
            'invitationMessage' => 'A custom message',
            'user_locale' => 'fr-FR',
        ];
    }
}
