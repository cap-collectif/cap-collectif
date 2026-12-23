<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;

return (static function (): Generator {
    yield 'proposalFormNotificationConfiguration1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setId(id: 1);
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };
})();
