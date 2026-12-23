<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateArgumentVote1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 12000);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateArgument1', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2015-01-01 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateArgumentVote2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 12001);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '5.5.5.5');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateArgument2', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2015-01-02 01:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateArgumentVote3' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 12002);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateArgument2', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2015-01-02 02:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    foreach (range(start: 6, end: 200) as $i) {
        yield 'debateConfinementArgument6Vote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgumentVote = new DebateArgumentVote();

            yield $debateArgumentVote;
            $debateArgumentVote->setId(id: (12002 + $i));
            $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateConfinement200', class: DebateArgument::class));
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
            $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 6, end: 100) as $i) {
        yield 'debateConfinementArgument7Vote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgumentVote = new DebateArgumentVote();

            yield $debateArgumentVote;
            $debateArgumentVote->setId(id: (12502 + $i));
            $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgumentVote->setIpAddress(ipAddress: $i . '.' . $i . '.' . $i . '.' . $i);
            $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateConfinement199', class: DebateArgument::class));
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
            $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 6, end: 50) as $i) {
        yield 'debateConfinementArgument8Vote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgumentVote = new DebateArgumentVote();

            yield $debateArgumentVote;
            $debateArgumentVote->setId(id: (12702 + $i));
            $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgumentVote->setIpAddress(ipAddress: $i . '.' . $i . '.' . $i . '.' . $i);
            $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateConfinement198', class: DebateArgument::class));
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
            $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    yield 'davEmailingFor1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 100018);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '18.18.18.18');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daEmailingFor', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'davEmailingFor2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 100019);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingUser5', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '18.18.18.18');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daEmailingFor', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'davEmailingAgainst1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 100020);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingUser4', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '19.19.19.19');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daEmailingAgainst', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'davEmailingAgainst2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 100021);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingUser3', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '19.19.19.19');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daEmailingAgainst', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'davEmailingAgainst3' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgumentVote = new DebateArgumentVote();

        yield $debateArgumentVote;
        $debateArgumentVote->setId(id: 100022);
        $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingUser2', class: User::class));
        $debateArgumentVote->setIpAddress(ipAddress: '19.19.19.19');
        $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daEmailingAgainst', class: DebateArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };
})();
