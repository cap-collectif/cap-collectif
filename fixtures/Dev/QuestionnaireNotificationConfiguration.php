<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\QuestionnaireNotificationConfiguration;

return (static function (): Generator {
    yield 'questionnaireNotificationConfiguration1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setEmail(email: 'toto@toto.com');
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: true);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: true);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: true);
    };

    yield 'questionnaireNotificationConfiguration2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationWithJumps' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationWithJumps2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfiguration11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationGroup' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationLotChoices' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationEvaluationIdf' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationExport' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationProjectWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationFood' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationConditionRequise' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: true);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: true);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: true);
    };

    yield 'qNotifConfigAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationOwnerWithtoutStep' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationOwnerAnonymous' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationOrganization' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationOrganization2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };

    yield 'questionnaireNotificationConfigurationJumps' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyCreate(onQuestionnaireReplyCreate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyUpdate(onQuestionnaireReplyUpdate: false);
        $questionnaireNotificationConfiguration->setOnQuestionnaireReplyDelete(onQuestionnaireReplyDelete: false);
    };
})();
