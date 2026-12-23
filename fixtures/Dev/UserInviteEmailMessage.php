<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;

return (static function (): Generator {
    yield 'remEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'remInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'remEmailMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'waiting_sending');
        $userInviteEmailMessage->setMailerId(mailerId: 'message1');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'expiredEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'expiredInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'expiredEmailMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message2');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'projectAdminEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'projectAdminInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'projectAdminEmailMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'waiting_sending');
        $userInviteEmailMessage->setMailerId(mailerId: 'message3');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'userGroupEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'userGroupInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'userGroupEmailMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'waiting_sending');
        $userInviteEmailMessage->setMailerId(mailerId: 'message4');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'acceptedEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'acceptedInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'acceptedInvitation2');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message5');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'expiredEmailMessage2' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'acceptedInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'acceptedInvitation1');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message6');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'failedEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'failedInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'failedInvitation');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'send_failure');
        $userInviteEmailMessage->setMailerId(mailerId: 'message7');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'ramEmailMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'ramInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'ramEmailMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-02 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'waiting_sending');
        $userInviteEmailMessage->setMailerId(mailerId: 'message8');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
    };

    yield 'organizationInvitationMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'organizationInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'organizationInvitationMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-29 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'waiting_sending');
        $userInviteEmailMessage->setMailerId(mailerId: 'message9');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
        $userInviteEmailMessage->setMessageType(messageType: 'user_invite.invitation_by_organization');
    };

    yield 'anotherExpiredInvitationMessage1' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'anotherExpiredInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'anotherExpiredInvitationMessage1');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-29 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message10');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
        $userInviteEmailMessage->setMessageType(messageType: 'user_invite.invitation_by_organization');
    };

    yield 'anotherExpiredInvitationMessage2' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'anotherExpiredInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'anotherExpiredInvitationMessage2');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-29 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message11');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
        $userInviteEmailMessage->setMessageType(messageType: 'user_invite.invitation_by_organization');
    };

    yield 'expiredInvitationRelaunchedMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'expiredInvitationRelaunched', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'expiredInvitationRelaunchedMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-29 00:00:51'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message12');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
        $userInviteEmailMessage->setMessageType(messageType: 'user_invite.invitation_by_organization');
    };

    yield 'redirectInvitationMessage' => static function (PlatformFixtures $fixtures): Generator {
        $userInviteEmailMessage = new UserInviteEmailMessage(invitation: $fixtures->getReference(name: 'redirectInvitation', class: UserInvite::class));

        yield $userInviteEmailMessage;
        $userInviteEmailMessage->setId(id: 'redirectInvitationMessage');
        $userInviteEmailMessage->setCreatedAt(createdAt: new DateTime(datetime: '2025-03-05 10:00:50'));
        $userInviteEmailMessage->setInternalStatus(internalStatus: 'sent');
        $userInviteEmailMessage->setMailerId(mailerId: 'message13');
        $userInviteEmailMessage->setMailerType(mailerType: 'mandrill');
        $userInviteEmailMessage->setMessageType(messageType: 'user_invite.invitation');
    };
})();
