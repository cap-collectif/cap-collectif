<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\SourceVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'sourceVote1' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60000);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source1', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 01:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 01:00:00'));
    };

    yield 'sourceVote2' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60001);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source35', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'user3', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 02:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 02:00:00'));
    };

    yield 'sourceVote3' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60002);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source43', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 03:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 03:00:00'));
    };

    yield 'sourceVote4' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60003);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source43', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 04:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 04:00:00'));
    };

    yield 'sourceVote5' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60004);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source44', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 04:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 04:00:00'));
    };

    yield 'sourceVote6' => static function (PlatformFixtures $fixtures): Generator {
        $sourceVote = new SourceVote();

        yield $sourceVote;
        $sourceVote->setId(id: 60005);
        $sourceVote->setSource(source: $fixtures->getReference(name: 'source45', class: Source::class));
        $sourceVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $sourceVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-21 04:00:00'));
        $sourceVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 04:00:00'));
    };
})();
