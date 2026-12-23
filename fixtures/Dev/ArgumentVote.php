<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\ArgumentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 3) as $i) {
        yield 'argumentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argumentVote = new ArgumentVote();

            yield $argumentVote;
            $argumentVote->setId(id: (int) ('500' . $i));
            $argumentVote->setArgument(argument: $fixtures->getReference(name: 'argument1', class: Argument::class));
            $argumentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $argumentVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $argumentVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    foreach (range(start: 6, end: 10) as $i) {
        yield 'argumentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argumentVote = new ArgumentVote();

            yield $argumentVote;
            $argumentVote->setId(id: (int) ('500' . $i));
            $argumentVote->setArgument(argument: $fixtures->getReference(name: 'argument204', class: Argument::class));
            $argumentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $argumentVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $argumentVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'argumentVote11' => static function (PlatformFixtures $fixtures): Generator {
        $argumentVote = new ArgumentVote();

        yield $argumentVote;
        $argumentVote->setId(id: 50011);
        $argumentVote->setArgument(argument: $fixtures->getReference(name: 'argument252', class: Argument::class));
        $argumentVote->setUser(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $argumentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 01:00:00'));
        $argumentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 01:00:00'));
    };

    yield 'argumentVote12' => static function (PlatformFixtures $fixtures): Generator {
        $argumentVote = new ArgumentVote();

        yield $argumentVote;
        $argumentVote->setId(id: 50012);
        $argumentVote->setArgument(argument: $fixtures->getReference(name: 'argument254', class: Argument::class));
        $argumentVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $argumentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 02:00:00'));
        $argumentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 02:00:00'));
    };

    yield 'argumentVote13' => static function (PlatformFixtures $fixtures): Generator {
        $argumentVote = new ArgumentVote();

        yield $argumentVote;
        $argumentVote->setId(id: 50013);
        $argumentVote->setArgument(argument: $fixtures->getReference(name: 'argument255', class: Argument::class));
        $argumentVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argumentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 03:00:00'));
        $argumentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 03:00:00'));
    };
})();
