<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'inviteWelcomatic' => static function (PlatformFixtures $fixtures): Generator {
        $pendingOrganizationInvitation = new PendingOrganizationInvitation();

        yield $pendingOrganizationInvitation;
        $pendingOrganizationInvitation->setId(id: 'inviteWelcomatic');
        $pendingOrganizationInvitation->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $pendingOrganizationInvitation->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $pendingOrganizationInvitation->setRole(role: 'admin');
        $pendingOrganizationInvitation->setToken(token: 'token1');
        $pendingOrganizationInvitation->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $pendingOrganizationInvitation->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
    };

    yield 'inviteMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $pendingOrganizationInvitation = new PendingOrganizationInvitation();

        yield $pendingOrganizationInvitation;
        $pendingOrganizationInvitation->setId(id: 'inviteMaxime');
        $pendingOrganizationInvitation->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $pendingOrganizationInvitation->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $pendingOrganizationInvitation->setRole(role: 'user');
        $pendingOrganizationInvitation->setToken(token: 'token2');
        $pendingOrganizationInvitation->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $pendingOrganizationInvitation->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
    };

    yield 'inviteTotoWithEmail' => static function (PlatformFixtures $fixtures): Generator {
        $pendingOrganizationInvitation = new PendingOrganizationInvitation();

        yield $pendingOrganizationInvitation;
        $pendingOrganizationInvitation->setId(id: 'inviteTotoWithEmail');
        $pendingOrganizationInvitation->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $pendingOrganizationInvitation->setRole(role: 'user');
        $pendingOrganizationInvitation->setEmail(email: 'toto@cap-collectif.com');
        $pendingOrganizationInvitation->setToken(token: 'token3');
        $pendingOrganizationInvitation->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $pendingOrganizationInvitation->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-01-01 00:00:00')));
    };
})();
