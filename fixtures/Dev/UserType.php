<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'UserType1' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '1');
        $userType->setMedia(media: $fixtures->getReference(name: 'UserTypeCitizen', class: Media::class));
    };

    yield 'UserType2' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '2');
        $userType->setMedia(media: $fixtures->getReference(name: 'UserTypeBusiness', class: Media::class));
    };

    yield 'UserType3' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '3');
        $userType->setMedia(media: $fixtures->getReference(name: 'UserTypeNonprofit', class: Media::class));
    };

    yield 'UserType4' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '4');
    };

    yield 'UserType5' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '5');
        $userType->setMedia(media: $fixtures->getReference(name: 'UserTypeActivist', class: Media::class));
    };

    yield 'UserTypeEmaling' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '6');
    };
})();
