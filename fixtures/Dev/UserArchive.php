<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserArchive;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'userArchive1' => static function (PlatformFixtures $fixtures): Generator {
        $userArchive = new UserArchive();

        yield $userArchive;
        $userArchive->setId(id: 'userArchive1');
        $userArchive->setRequestedAt(requestedAt: new DateTime(datetime: '2019-05-27'));
        $userArchive->setReady(ready: false);
        $userArchive->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'userArchive2' => static function (PlatformFixtures $fixtures): Generator {
        $userArchive = new UserArchive();

        yield $userArchive;
        $userArchive->setId(id: 'userArchive2');
        $userArchive->setRequestedAt(requestedAt: new DateTime(datetime: '2018-05-27'));
        $userArchive->setReady(ready: true);
        $userArchive->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'userArchive3' => static function (PlatformFixtures $fixtures): Generator {
        $userArchive = new UserArchive();

        yield $userArchive;
        $userArchive->setId(id: 'userArchive3');
        $userArchive->setRequestedAt(requestedAt: new DateTime(datetime: '2019-05-27'));
        $userArchive->setReady(ready: false);
        $userArchive->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
    };
})();
