<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\UserInvite;

return (static function (): Generator {
    yield 'remInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'remInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-01 00:00:51'));
        $userInvite->setEmail(email: 'rem@chan.com');
        $userInvite->setToken(token: 'oniiiichaaan');
        $userInvite->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
        $userInvite->setIsAdmin(isAdmin: true);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
    };

    yield 'ramInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'ramInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-02 00:00:51'));
        $userInvite->setEmail(email: 'ram@chan.com');
        $userInvite->setToken(token: 'daiski');
        $userInvite->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
    };

    yield 'expiredInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'expiredInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-03 00:00:51'));
        $userInvite->setEmail(email: 'sad@expired.com');
        $userInvite->setToken(token: 'sorryiamtheexpiredtoken');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '1999-03-02 00:00:51'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
    };

    yield 'anotherExpiredInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'anotherExpiredInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-03 00:00:51'));
        $userInvite->setEmail(email: 'expired@wasreminded.com');
        $userInvite->setToken(token: 'iamalsoanexpiredtoken');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '1999-03-02 00:00:51'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
    };

    yield 'expiredInvitationRelaunched' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'expiredInvitationRelaunched');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-03 00:00:51'));
        $userInvite->setEmail(email: 'im@expired.too');
        $userInvite->setToken(token: 'sorryiamanexpiredtokentoo');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '1999-03-02 00:00:51'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
    };

    yield 'projectAdminInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'projectAdminInvitation');
        $userInvite->setCreatedAt(createdAt: (new DateTime(datetime: '2020-03-03 00:00:51')));
        $userInvite->setEmail(email: 'toto@project_admin.com');
        $userInvite->setToken(token: 'iamtheprojectadmintoken');
        $userInvite->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: true);
    };

    yield 'userGroupInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'userGroupInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-04 00:00:51'));
        $userInvite->setEmail(email: 'user-invited-in-group@gmail.com');
        $userInvite->setToken(token: 'invitedgrouptoken');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:10'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
        $userInvite->addGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'acceptedInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'acceptedInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-04 00:00:51'));
        $userInvite->setEmail(email: 'theo@cap-collectif.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:10'));
        $userInvite->setIsAdmin(isAdmin: true);
        $userInvite->setIsProjectAdmin(isProjectAdmin: true);
        $userInvite->setToken(token: 'acceptedtoken');
    };

    yield 'anotherAcceptedInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'anotherAcceptedInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-04 00:00:51'));
        $userInvite->setEmail(email: 'myriam@cap-collectif.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:10'));
        $userInvite->setIsAdmin(isAdmin: true);
        $userInvite->setIsProjectAdmin(isProjectAdmin: true);
        $userInvite->setToken(token: 'acceptedtoken666');
    };

    yield 'failedInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'failedInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-04 00:00:51'));
        $userInvite->setEmail(email: 'failed@invitation.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:10'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
        $userInvite->setToken(token: 'failedtoken');
    };

    yield 'redirectInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'redirectInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2022-04-25 00:00:00'));
        $userInvite->setEmail(email: 'redirect@invitation.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:00'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
        $userInvite->setToken(token: 'redirectInvitationToken');
        $userInvite->setRedirectionUrl(redirectionUrl: 'https://capco.dev/project/debats-ouvert-sans-vote/debate/debat-ouvert-sans-vote');
    };

    yield 'organizationInvitation' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'organizationInvitation');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-29 00:00:00'));
        $userInvite->setEmail(email: 'toto@cap-collectif.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2030-01-01 00:00:00'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
        $userInvite->setToken(token: 'organizationInvitationToken');
        $userInvite->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
    };
})();
