<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;

return (static function (): Generator {
    yield 'organizationCypress' => static function (PlatformFixtures $fixtures): Generator {
        $organization = new Organization();

        yield $organization;
        $organization->setId(id: 'organizationCypress');
        $organization->setEmail(email: 'test@toto.com');
        $organization->setCreatedAt(createdAt: new DateTime(datetime: '2024-11-20 00:00:00'));
    };
})();
