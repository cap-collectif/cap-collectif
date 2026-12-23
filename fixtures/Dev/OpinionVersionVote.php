<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 50) as $i) {
        yield 'opinionVersionVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVersionVote = new OpinionVersionVote();

            yield $opinionVersionVote;
            $opinionVersionVote->setId(id: (int) ('7000' . $i));
            $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'version2', class: OpinionVersion::class));
            $opinionVersionVote->setValue(value: 1);
            $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $opinionVersionVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinionVersionVote->setUpdatedAt(updatedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinionVersionVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'opinionVersionVote51' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersionVote = new OpinionVersionVote();

        yield $opinionVersionVote;
        $opinionVersionVote->setId(id: 700051);
        $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'version11', class: OpinionVersion::class));
        $opinionVersionVote->setValue(value: 0);
        $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $opinionVersionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2016-01-01'));
        $opinionVersionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-01'));
        $opinionVersionVote->setCreatedAt(createdAt: new DateTime(datetime: '2016-01-01'));
    };

    yield 'opinionVersionVote52' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersionVote = new OpinionVersionVote();

        yield $opinionVersionVote;
        $opinionVersionVote->setId(id: 700052);
        $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'version17', class: OpinionVersion::class));
        $opinionVersionVote->setValue(value: 1);
        $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVersionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2016-01-02'));
        $opinionVersionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-02'));
        $opinionVersionVote->setCreatedAt(createdAt: new DateTime(datetime: '2016-01-02'));
    };

    yield 'opinionVersionVote53' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersionVote = new OpinionVersionVote();

        yield $opinionVersionVote;
        $opinionVersionVote->setId(id: 700053);
        $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'version18', class: OpinionVersion::class));
        $opinionVersionVote->setValue(value: 1);
        $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVersionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2016-01-03'));
        $opinionVersionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-03'));
        $opinionVersionVote->setCreatedAt(createdAt: new DateTime(datetime: '2016-01-03'));
    };

    yield 'opinionVersionVote54' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersionVote = new OpinionVersionVote();

        yield $opinionVersionVote;
        $opinionVersionVote->setId(id: 700054);
        $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'versionMultiConsultExport1', class: OpinionVersion::class));
        $opinionVersionVote->setValue(value: 1);
        $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $publishedAt = new DateTime(datetime: '2020-04-03 03:00:00');
        $opinionVersionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVersionVote->setUpdatedAt(updatedAt: $publishedAt);
        $opinionVersionVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'opinionVersionVote55' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersionVote = new OpinionVersionVote();

        yield $opinionVersionVote;
        $opinionVersionVote->setId(id: 700055);
        $opinionVersionVote->setOpinionVersion(version: $fixtures->getReference(name: 'versionMultiConsultExport1', class: OpinionVersion::class));
        $opinionVersionVote->setValue(value: -1);
        $opinionVersionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $publishedAt = new DateTime(datetime: '2020-04-03 04:00:00');
        $opinionVersionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVersionVote->setUpdatedAt(updatedAt: $publishedAt);
        $opinionVersionVote->setCreatedAt(createdAt: $publishedAt);
    };
})();
