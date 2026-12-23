<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\EmailingCampaignUser;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Mailer\Enum\EmailingCampaignUserStatus;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'emailingCampaignUser1' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignToCovidParticipants', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'user666', class: User::class));
    };

    yield 'emailingCampaignUser2' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignToCovidParticipants', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: (new DateTime(datetime: '2023-01-01')));
    };

    yield 'emailingCampaignUser3' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithMailingList', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'userMickael', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: (new DateTime(datetime: '2025-07-03')));
    };

    yield 'emailingCampaignUser4' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithMailingList', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'userAgui', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Sent);
    };

    yield 'emailingCampaignUser5' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithMailingList', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'userTheo', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Error);
    };

    yield 'emailingCampaignUser6' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'ChristopheCassou', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: (new DateTime(datetime: '2025-07-03')));
    };

    yield 'emailingCampaignUser7' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Sent);
    };

    yield 'emailingCampaignUser8' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'user100', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Error);
    };

    yield 'emailingCampaignUser9' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setParticipant(participant: $fixtures->getReference(name: 'emailingParticipant5', class: Participant::class));
        $emailingCampaignUser->setSentAt(sentAt: (new DateTime(datetime: '2025-07-03')));
    };

    yield 'emailingCampaignUser10' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setParticipant(participant: $fixtures->getReference(name: 'emailingParticipant6', class: Participant::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Sent);
    };

    yield 'emailingCampaignUser11' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithAllRegistered', class: EmailingCampaign::class));
        $emailingCampaignUser->setParticipant(participant: $fixtures->getReference(name: 'emailingParticipant7', class: Participant::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Error);
    };

    yield 'emailingCampaignUser12' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithUserGroup', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: (new DateTime(datetime: '2025-07-03')));
    };

    yield 'emailingCampaignUser13' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithUserGroup', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'emailingUser1', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Sent);
    };

    yield 'emailingCampaignUser14' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaignUser = new EmailingCampaignUser();

        yield $emailingCampaignUser;
        $emailingCampaignUser->setEmailingCampaign(emailingCampaign: $fixtures->getReference(name: 'CampaignWithUserGroup', class: EmailingCampaign::class));
        $emailingCampaignUser->setUser(user: $fixtures->getReference(name: 'emailingUser2', class: User::class));
        $emailingCampaignUser->setSentAt(sentAt: new DateTime(datetime: '2025-07-03'));
        $emailingCampaignUser->setStatus(status: EmailingCampaignUserStatus::Error);
    };
})();
