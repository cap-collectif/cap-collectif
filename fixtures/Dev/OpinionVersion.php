<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Answer;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'version1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version1');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01'));
        $opinionVersion->setTitle(title: 'Modification 1');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVersion->setComment(comment: 'bououh');
        $opinionVersion->setRanking(ranking: 1);
        $opinionVersion->setAnswer(answer: $fixtures->getReference(name: 'answer2', class: Answer::class));
        $opinionVersion->setModerationToken(token: 'version1ModerationToken');
    };

    yield 'version2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version2');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-02'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-02'));
        $opinionVersion->setTitle(title: 'Modification 2');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVersion->setComment(comment: 'bououh');
        $opinionVersion->setRanking(ranking: 2);
    };

    yield 'version3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version3');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-03'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-03'));
        $opinionVersion->setTitle(title: 'Modification 3');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVersion->setComment(comment: 'bououh');
        $opinionVersion->setRanking(ranking: 3);
    };

    foreach (range(start: 4, end: 10) as $i) {
        yield 'version' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVersion = new OpinionVersion();

            yield $opinionVersion;
            $opinionVersion->setId(id: 'version' . $i);
            $opinionVersion->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-04-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $opinionVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2015-04-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $opinionVersion->setTitle(title: 'Modification ' . $i);
            $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinionVersion->setTrashedStatus(status: 'visible');
            $opinionVersion->setTrashedAt(trashedAt: new DateTime(datetime: '2016-01-03'));
            $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
            $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion58', class: Opinion::class));
            $opinionVersion->setComment(comment: 'Coeur avec les doigts !');
            $opinionVersion->setRanking(ranking: 4);
        };
    }

    yield 'version11' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version11');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2015-02-03'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2015-02-03'));
        $opinionVersion->setTitle(title: 'Version sur une étape fermée');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion51', class: Opinion::class));
    };

    foreach (range(start: 12, end: 15) as $i) {
        yield 'version' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVersion = new OpinionVersion();

            yield $opinionVersion;
            $opinionVersion->setId(id: 'version' . $i);
            $opinionVersion->setTitle(title: 'Version non publiée n°' . $i);
            $opinionVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2016-04-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
            $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        };
    }

    yield 'version16' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version16');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-03'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-03'));
        $opinionVersion->setTitle(title: 'Modification 16');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion101', class: Opinion::class));
        $opinionVersion->setComment(comment: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setRanking(ranking: 4);
    };

    yield 'version17' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version17');
        $opinionVersion->setTitle(title: 'Je suis une opinion version d\'une opinion d\'une consultation dans un projet privé.');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-04'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-04'));
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user666', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion103', class: Opinion::class));
    };

    yield 'version18' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version18');
        $opinionVersion->setTitle(title: 'Je suis une opinion version d\'un opinion d\'une consultation dans un project avec un accès custom.');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-05'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-05'));
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion104', class: Opinion::class));
    };

    foreach (range(start: 19, end: 44) as $i) {
        yield 'version' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVersion = new OpinionVersion();

            yield $opinionVersion;
            $opinionVersion->setId(id: 'version' . $i);
            $opinionVersion->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-02-17 00:00:00'))->modify(modifier: "+ {$i} days"));
            $opinionVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days"));
            $opinionVersion->setTitle(title: 'Modification ' . $i);
            $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
            $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion101', class: Opinion::class));
            $opinionVersion->setComment(comment: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinionVersion->setRanking(ranking: 4);
        };
    }

    yield 'version45' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'version45');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2019-01-03'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2019-01-03'));
        $opinionVersion->setTitle(title: 'Modification sur un projet publique');
        $opinionVersion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVersion->setComment(comment: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinionVersion->setRanking(ranking: 4);
    };

    yield 'versionMultiConsultExport1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVersion = new OpinionVersion();

        yield $opinionVersion;
        $opinionVersion->setId(id: 'versionMultiConsultExport1');
        $opinionVersion->setPublishedAt(publishedAt: new DateTime(datetime: '2020-04-03 02:00:00'));
        $opinionVersion->setCreatedAt(createdAt: new DateTime(datetime: '2020-04-03 02:00:00'));
        $opinionVersion->setTitle(title: 'Amendement accentué');
        $opinionVersion->setBody(body: '<p>Texte amendé avec caractères spéciaux : été, naïf, élève.</p>');
        $opinionVersion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVersion->setParent(parent: $fixtures->getReference(name: 'opinionMultiConsultExportNew', class: Opinion::class));
        $opinionVersion->setComment(comment: '<p>Explication de l’amendement été &amp; naïf</p>');
        $opinionVersion->setRanking(ranking: 1);
    };
})();
