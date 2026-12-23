<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;

return (static function (): Generator {
    yield 'proposalFormNotificationConfiguration1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
    };

    yield 'proposalFormNotificationConfiguration3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: false);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
    };

    yield 'proposalFormNotificationConfiguration6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: false);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
    };

    yield 'proposalFormNotificationConfiguration8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration10' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: false);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: false);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
    };

    yield 'proposalFormNotificationConfiguration11' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration12' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration13' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration14' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfiguration15' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
    };

    yield 'proposalFormNotificationConfigurationCafetier' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
        $proposalFormNotificationConfiguration->setOnProposalNewsCreate(onProposalNewsCreate: true);
        $proposalFormNotificationConfiguration->setOnProposalNewsUpdate(onProposalNewsUpdate: true);
        $proposalFormNotificationConfiguration->setOnProposalNewsDelete(onProposalNewsDelete: true);
    };

    yield 'proposalFormNotificationConfigurationIDF' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
        $proposalFormNotificationConfiguration->setOnProposalNewsCreate(onProposalNewsCreate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsUpdate(onProposalNewsUpdate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsDelete(onProposalNewsDelete: false);
    };

    yield 'proposalFormProjectWithOwnerNotificationConfiguration' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: true);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: true);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: true);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: true);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: true);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: true);
        $proposalFormNotificationConfiguration->setOnProposalNewsCreate(onProposalNewsCreate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsUpdate(onProposalNewsUpdate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsDelete(onProposalNewsDelete: false);
        $proposalFormNotificationConfiguration->setEmail(email: 'theo@cap-collectif.com');
    };

    yield 'proposalFormCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: false);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: false);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsCreate(onProposalNewsCreate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsUpdate(onProposalNewsUpdate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsDelete(onProposalNewsDelete: false);
    };

    yield 'proposalFormCollectNoVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalFormNotificationConfiguration = new ProposalFormNotificationConfiguration();

        yield $proposalFormNotificationConfiguration;
        $proposalFormNotificationConfiguration->setOnCreate(onCreate: false);
        $proposalFormNotificationConfiguration->setOnUpdate(onUpdate: false);
        $proposalFormNotificationConfiguration->setOnDelete(onDelete: false);
        $proposalFormNotificationConfiguration->setOnCommentCreate(onCommentCreate: false);
        $proposalFormNotificationConfiguration->setOnCommentUpdate(onCommentUpdate: false);
        $proposalFormNotificationConfiguration->setOnCommentDelete(onCommentDelete: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsCreate(onProposalNewsCreate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsUpdate(onProposalNewsUpdate: false);
        $proposalFormNotificationConfiguration->setOnProposalNewsDelete(onProposalNewsDelete: false);
    };
})();
