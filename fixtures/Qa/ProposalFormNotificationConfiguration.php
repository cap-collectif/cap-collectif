<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;

return (static function (): Generator {
    yield 'proposalFormNotificationConfigurationBP' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: false);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
    };
})();
