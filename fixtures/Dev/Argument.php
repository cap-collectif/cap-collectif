<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'argument1' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument1');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion2', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $argument->setBody(body: 'Coucou, je suis un bel argument !');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 01:00:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 01:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01 01:00:00'));
        $argument->setModerationToken(token: 'argument1ModerationToken');
    };

    yield 'argument2' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument2');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion2', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 02:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01 02:00:00'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 02:00:00'));
    };

    yield 'argument3trashed' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument3trashed');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion2', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setTrashedStatus(status: 'invisible');
        $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2017-03-01'));
        $argument->setTrashedReason(trashedReason: 'moderation-guideline-violation');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 03:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01 03:00:00'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 03:00:00'));
    };

    foreach (range(start: 3, end: 95) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
            $argument->setType(type: 1);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>`');
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01 00:00:00'));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    foreach (range(start: 96, end: 99) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01'));
        };
    }

    yield 'argument100' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument100');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-01-01 22:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-02-01 22:00:00'));
    };

    foreach (range(start: 101, end: 150) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion' . ($i - 97), class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01'));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setTrashedStatus(status: 'visible');
            $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2017-03-01'));
        };
    }

    foreach (range(start: 151, end: 175) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion' . ($i - 122), class: Opinion::class));
            $argument->setType(type: 1);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01'));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
            $argument->setTrashedStatus(status: 'invisible');
            $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2017-03-01'));
        };
    }

    foreach (range(start: 176, end: 200) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion' . ($i - 147), class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01'));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        };
    }

    yield 'argument201' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument201');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion51', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-01'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2017-01-01'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-01'));
    };

    yield 'argument202' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument202');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion51', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-02'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-02'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-02'));
    };

    yield 'argument203' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument203');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion52', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-03'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-03'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-03'));
    };

    yield 'argument204' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument204');
        $argument->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-04'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-04'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-04'));
    };

    yield 'argument205' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument205');
        $argument->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-05'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-05'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-05'));
    };

    yield 'argument206' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument206');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: 'Que la force soit avec toi.');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-06'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-06'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-06'));
        $argument->setModerationToken(token: 'argument206ModerationToken');
    };

    yield 'argument207' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument207');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: 'Que la force soit avec toi et avec Yoda.');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-07'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-07'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-07'));
        $argument->setModerationToken(token: 'argument207ModerationToken');
    };

    yield 'argument208' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument208');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: 'Le spam c cool');
        $argument->setTrashedStatus(status: 'visible');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-08'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-08'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-08'));
        $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2019-03-08'));
        $argument->setTrashedReason(trashedReason: 'moderation-guideline-violation');
    };

    foreach (range(start: 209, end: 210) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
            $argument->setType(type: 1);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2017-06-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: (new DateTime(datetime: '2017-06-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-06-01 00:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    yield 'argument211' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument211');
        $argument->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01 02:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2016-03-01 02:00:00'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01 02:00:00'));
    };

    yield 'argument212' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument212');
        $argument->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version11', class: OpinionVersion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
    };

    foreach (range(start: 213, end: 250) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion69', class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
            $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2019-03-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: (new DateTime(datetime: '2019-03-01 00:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-03-01 00:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    yield 'argument251' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument251');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argument->setBody(body: 'Coucou, je suis un bel argument !');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-06-01 00:51:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-01 00:51:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-06-01 00:51:00'));
    };

    yield 'argument252' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument252');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argument->setBody(body: 'Coucou, je suis un bel argument !');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-06-01 00:52:00'));
    };

    yield 'argument253' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument253');
        $argument->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version16', class: OpinionVersion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01 03:00:00'));
        $argument->setBody(body: '<p>Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus.</p>');
    };

    yield 'argument254' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument254');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion103', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user666', class: User::class));
        $argument->setBody(body: 'Je suis un argument sur une opinion dans une consultation d\'une étape de consultation provenant d\'un projet privé (admin).');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-06-01 00:52:00'));
    };

    yield 'argument255' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument255');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion104', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $argument->setBody(body: 'Bonjour je suis un argument sur une opinion dans une consultation d\'une étape de consultation provenant d\'un projet avec des accès custom.');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-06-01 00:52:00'));
    };

    foreach (range(start: 256, end: 258) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInFirstSection81', class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $argument->setBody(body: 'Bonjour je suis un argument sur une opinion dans une consultation d\'une étape de multi consultation dans la première section');
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-06-01 01:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2017-06-01 01:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: (new DateTime(datetime: '2019-06-01 01:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    foreach (range(start: 259, end: 261) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInSecondSection86', class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $argument->setBody(body: 'Bonjour je suis un argument sur une opinion dans la première consultation d\'une étape de multi consultation dans la deuxième section');
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-06-01 02:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2017-06-01 02:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: (new DateTime(datetime: '2019-06-01 02:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    foreach (range(start: 262, end: 266) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationSecondInFirstSection98', class: Opinion::class));
            $argument->setType(type: 0);
            $argument->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $argument->setBody(body: 'Bonjour je suis un argument sur une opinion dans la deuxième consultation d\'une étape de multi consultation dans la première section');
            $argument->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-06-01 03:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setCreatedAt(createdAt: (new DateTime(datetime: '2017-06-01 03:00:00'))->modify(modifier: "+ {$i} days"));
            $argument->setUpdatedAt(date: (new DateTime(datetime: '2019-06-01 03:00:00'))->modify(modifier: "+ {$i} days"));
        };
    }

    yield 'argument267' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument267');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion101', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $argument->setBody(body: 'Argument sur une opinion dans un project privé');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-01 00:52:00'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-06-01 00:52:00'));
    };

    yield 'english_trashed_argument' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argument268');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'english_user', class: User::class));
        $argument->setBody(body: 'Spam is cool');
        $argument->setTrashedStatus(status: 'visible');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-08'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-08'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2019-03-08'));
        $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2019-03-08'));
        $argument->setTrashedReason(trashedReason: 'moderation-guideline-violation');
    };

    yield 'argEmailing1' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argEmailing1');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $argument->setType(type: 1);
        $argument->setAuthor(author: $fixtures->getReference(name: 'emailingUser16', class: User::class));
        $argument->setBody(body: 'Pour :)');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-25'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-25'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2025-08-25'));
    };

    yield 'argEmailing2' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argEmailing2');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'emailingUser11', class: User::class));
        $argument->setBody(body: 'Contre :(');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-25'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-25'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2025-08-25'));
    };

    yield 'argEmailing3' => static function (PlatformFixtures $fixtures): Generator {
        $argument = new Argument();

        yield $argument;
        $argument->setId(id: 'argEmailing3');
        $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $argument->setType(type: 0);
        $argument->setAuthor(author: $fixtures->getReference(name: 'emailingUser11', class: User::class));
        $argument->setBody(body: 'Poubelle !');
        $argument->setTrashedStatus(status: 'visible');
        $argument->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-25'));
        $argument->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-25'));
        $argument->setUpdatedAt(date: new DateTime(datetime: '2025-08-25'));
        $argument->setTrashedAt(trashedAt: new DateTime(datetime: '2025-08-25'));
        $argument->setTrashedReason(trashedReason: 'moderation-guideline-violation');
    };
})();
