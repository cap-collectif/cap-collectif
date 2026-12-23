<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'organizationMember1' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'userMickael', class: User::class));
        $organizationMember->setRole(role: 'admin');
    };

    yield 'organizationMember2' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'userOmar', class: User::class));
        $organizationMember->setRole(role: 'user');
    };

    yield 'organizationMember4' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'user6', class: User::class));
        $organizationMember->setRole(role: 'user');
    };

    yield 'organizationMember5' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'user101', class: User::class));
        $organizationMember->setRole(role: 'user');
    };

    yield 'organizationMember7' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $organizationMember->setRole(role: 'admin');
    };

    yield 'organizationMember8' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'ChristopheCassou', class: User::class));
        $organizationMember->setRole(role: 'user');
    };

    yield 'organizationMember9' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'userMultipleOrganizations', class: User::class));
        $organizationMember->setRole(role: 'user');
    };

    yield 'organizationMember10' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'userMultipleOrganizations', class: User::class));
        $organizationMember->setRole(role: 'user');
    };
})();
