<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'UserType1' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '1');
    };

    yield 'UserType2' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '2');
    };

    yield 'UserType3' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '3');
    };

    yield 'UserType4' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '4');
    };
})();
