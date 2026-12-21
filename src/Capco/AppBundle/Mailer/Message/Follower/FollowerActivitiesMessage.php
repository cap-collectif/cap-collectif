<?php

namespace Capco\AppBundle\Mailer\Message\Follower;

use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\AppBundle\Model\UserActivity;

final class FollowerActivitiesMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'your-activity-summary-of';
    public const TEMPLATE = '@CapcoMail/notifyFollowerActivities.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(UserActivity $activity, array $params): array
    {
        return [
            'sendAt' => $params['sendAt'],
            'username' => $activity->getUsername(),
            'siteName' => $params['siteName'],
            'timezone' => $params['sendAt']->getTimezone(),
            'baseUrl' => rtrim(string: (string) $params['baseURL'], characters: '/'),
            'urlManagingFollowings' => $activity->getUrlManagingFollowings(),
        ] + FollowerActivitiesDigest::build(
            userProjects: $activity->getUserProjects(),
            primaryColor: $params['primaryColor'] ?? null,
            primaryTextColor: $params['primaryTextColor'] ?? null
        );
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(UserActivity $activity, array $params): array
    {
        return [
            '{siteName}' => $params['siteName'],
        ];
    }
}
