<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'organizationMember' => static function (PlatformFixtures $fixtures): Generator {
        $organizationMember = new OrganizationMember();

        yield $organizationMember;
        $organizationMember->setOrganization(organization: $fixtures->getReference(name: 'organizationCypress', class: Organization::class));
        $organizationMember->setUser(user: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $organizationMember->setRole(role: 'admin');
    };
})();
