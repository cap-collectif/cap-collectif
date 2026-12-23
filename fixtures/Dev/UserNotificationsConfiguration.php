<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserNotificationsConfiguration;

return (static function (): Generator {
    yield 'allDisabledUserNotifications' => static function (PlatformFixtures $fixtures): Generator {
        $userNotificationsConfiguration = new UserNotificationsConfiguration();

        yield $userNotificationsConfiguration;
        $userNotificationsConfiguration->setOnProposalCommentMail(onProposalCommentMail: false);
        $userNotificationsConfiguration->setUnsubscribeToken(unsubscribeToken: 'user-unsubscribe-token');
        $userNotificationsConfiguration->setId(id: 'allDisabledUserNotifications');
    };

    yield 'adminNotificationConfiguration' => static function (PlatformFixtures $fixtures): Generator {
        $userNotificationsConfiguration = new UserNotificationsConfiguration();

        yield $userNotificationsConfiguration;
        $userNotificationsConfiguration->setOnProposalCommentMail(onProposalCommentMail: true);
        $userNotificationsConfiguration->setUnsubscribeToken(unsubscribeToken: 'admin-unsubscribe-token');
        $userNotificationsConfiguration->setId(id: 'adminNotificationConfiguration');
    };
})();
