<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\UserRequirement;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'userRequirement1' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user5', class: User::class), requirement: $fixtures->getReference(name: 'requirement1', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement2' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement1', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement3' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement2', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement4' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement3', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement5' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement4', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement6' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement5', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement7' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement6', class: Requirement::class), value: true);

        yield $userRequirement;
    };

    yield 'userRequirement8' => static function (PlatformFixtures $fixtures): Generator {
        $userRequirement = new UserRequirement(user: $fixtures->getReference(name: 'user_not_confirmed', class: User::class), requirement: $fixtures->getReference(name: 'requirement7', class: Requirement::class), value: true);

        yield $userRequirement;
    };
})();
