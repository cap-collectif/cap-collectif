<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\PublicApiToken;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'token1' => static function (PlatformFixtures $fixtures): Generator {
        $publicApiToken = new PublicApiToken(user: $fixtures->getReference(name: 'user4', class: User::class), value: 'iamthetokenofadmin');

        yield $publicApiToken;
    };

    yield 'token2' => static function (PlatformFixtures $fixtures): Generator {
        $publicApiToken = new PublicApiToken(user: $fixtures->getReference(name: 'user5', class: User::class), value: 'iamthetokenofuser');

        yield $publicApiToken;
    };

    yield 'token3' => static function (PlatformFixtures $fixtures): Generator {
        $publicApiToken = new PublicApiToken(user: $fixtures->getReference(name: 'userSpyl', class: User::class), value: 'iamthetokenofsuperadmin');

        yield $publicApiToken;
    };
})();
