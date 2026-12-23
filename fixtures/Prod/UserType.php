<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'UserType1' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: $fixtures->faker->uuid());
    };

    yield 'UserType2' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: $fixtures->faker->uuid());
    };

    yield 'UserType3' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: $fixtures->faker->uuid());
    };

    yield 'UserType4' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: $fixtures->faker->uuid());
    };
})();
