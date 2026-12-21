<?php

namespace Capco\AppBundle\Mailer\Message\UserInvite;

use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

final class UserInviteNewInvitationByOrganization extends AbstractExternalMessage
{
    public const SUBJECT = 'notification-subject-organization-invite';
    public const TEMPLATE = '@CapcoMail/UserInvite/newInvitationByOrganization.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(UserInvite $invite, array $params): array
    {
        return [
            'organizationName' => self::escape(string: $params['organizationName']),
            'plateformName' => $params['platformName'],
        ];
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
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'platformName' => $params['platformName'],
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
