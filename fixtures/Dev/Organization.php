<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Organization\Organization;

return (static function (): Generator {
    yield 'organization1' => static function (PlatformFixtures $fixtures): Generator {
        $organization = new Organization();

        yield $organization;
        $organization->setId(id: 'organization1');
        $organization->setEmail(email: 'orga1@toto.com');
        $organization->setCreatedAt(createdAt: new DateTime(datetime: '2022-08-03 00:00:00'));
    };

    yield 'organization2' => static function (PlatformFixtures $fixtures): Generator {
        $organization = new Organization();

        yield $organization;
        $organization->setId(id: 'organization2');
        $organization->setLogo(logo: $fixtures->getReference(name: 'GiecLogo', class: Media::class));
        $organization->setBanner(banner: $fixtures->getReference(name: 'WarmingStripes', class: Media::class));
        $organization->setEmail(email: 'ipcc-sec@wmo.int');
        $organization->setCreatedAt(createdAt: new DateTime(datetime: '2022-08-02 00:00:00'));
    };

    yield 'organizationWithoutMembers' => static function (PlatformFixtures $fixtures): Generator {
        $organization = new Organization();

        yield $organization;
        $organization->setId(id: 'organizationWithoutMembers');
        $organization->setEmail(email: 'nomembers@nothing.com');
        $organization->setCreatedAt(createdAt: new DateTime(datetime: '2022-08-01 00:00:00'));
    };

    yield 'organizationDeleted' => static function (PlatformFixtures $fixtures): Generator {
        $organization = new Organization();

        yield $organization;
        $organization->setId(id: 'organizationDeleted');
        $organization->setEmail(email: 'organization@deleted.com');
        $organization->setCreatedAt(createdAt: new DateTime(datetime: '2022-08-01 00:00:00'));
        $organization->setDeletedAt(deletedAt: new DateTime(datetime: '2022-09-01 00:00:00'));
    };
})();
