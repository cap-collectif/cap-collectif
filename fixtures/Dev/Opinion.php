<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Answer;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'opinion1' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion1');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion 1');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 01:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-01 01:00:00'));
        $opinion->setBody(body: 'On va bientôt me mettre à la corbeille');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType8', class: OpinionType::class));
        $opinion->setModerationToken(token: 'opinion1ModerationToken');
    };

    yield 'opinion2' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion2');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion 2');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 02:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-01 02:00:00'));
        $opinion->setBody(body: 'Magni voluptates' . "\n" . 'harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.' . "\n" . '');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType9', class: OpinionType::class));
    };

    yield 'opinion3' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion3');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion 3');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 03:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-01 03:00:00'));
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType10', class: OpinionType::class));
    };

    yield 'opinion4' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion4');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion 4');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 04:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-01 04:00:00'));
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType10', class: OpinionType::class));
    };

    yield 'opinion5' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion5');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion sans sources');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 05:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-01-01 05:00:00'));
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType9', class: OpinionType::class));
    };

    foreach (range(start: 6, end: 40) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-03-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-03-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setPinned(pinned: $fixtures->faker->boolean());
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType9', class: OpinionType::class));
        };
    }

    foreach (range(start: 41, end: 50) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-03-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setPinned(pinned: $fixtures->faker->boolean());
            $opinion->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType10', class: OpinionType::class));
        };
    }

    yield 'opinion51' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion51');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 02:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 02:00:00'));
        $opinion->setTitle(title: 'Opinion 51');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType12', class: OpinionType::class));
    };

    yield 'opinion52' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion52');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 02:00:01'));
        $opinion->setTitle(title: 'Opinion 52');
        $opinion->setBody(body: 'Contenu de ma super opinion !');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType11', class: OpinionType::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 02:00:01'));
        $opinion->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-01 02:00:01'));
    };

    yield 'opinion53' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion53');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 03:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 03:00:00'));
        $opinion->setTitle(title: 'Opinion 53');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType12', class: OpinionType::class));
    };

    yield 'opinion54' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion54');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 04:00:00'));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 04:00:00'));
        $opinion->setTitle(title: 'Opinion 54');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType8', class: OpinionType::class));
    };

    yield 'opinion55' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion55');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 05:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 05:00:00'));
        $opinion->setTitle(title: 'Opinion 55');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType9', class: OpinionType::class));
    };

    yield 'opinion56' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion56');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $opinion->setTitle(title: 'Opinion 56');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType10', class: OpinionType::class));
    };

    yield 'opinion57' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion57');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 07:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 07:00:00'));
        $opinion->setTitle(title: 'Article 1');
        $opinion->setSlug(slug: 'article-1');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinion->setPosition(position: 1);
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
    };

    yield 'opinion58' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion58');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 08:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 08:00:00'));
        $opinion->setTitle(title: 'Article 3');
        $opinion->setSlug(slug: 'article-3');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinion->setPosition(position: 3);
    };

    yield 'opinion59' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion59');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 10:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 10:00:00'));
        $opinion->setTitle(title: 'Article 2');
        $opinion->setSlug(slug: 'article-2');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinion->setPosition(position: 2);
    };

    yield 'opinion60' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion60');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 11:00:00'));
        $opinion->setTitle(title: 'Article');
        $opinion->setSlug(slug: 'article-0');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 11:00:00'));
        $opinion->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-01 00:00:00'));
        $opinion->setBody(body: 'Super opinion de malade');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
        $opinion->setPosition(position: 1);
        $opinion->setAnswer(answer: $fixtures->getReference(name: 'answer1', class: Answer::class));
        $opinion->setModerationToken(token: 'opinion60ModerationToken');
    };

    yield 'opinion61' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion61');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 12:00:00'));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 12:00:00'));
        $opinion->setTitle(title: 'Lié à article et épinglé');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setPinned(pinned: true);
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
        $opinion->setPosition(position: 1);
    };

    yield 'opinion62' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion62');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setTitle(title: 'Très lié à article');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 13:00:00'));
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
        $opinion->setPosition(position: 1);
    };

    yield 'opinion63' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion63');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setTitle(title: 'Article visible à la corbeille');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 14:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 14:00:00'));
        $opinion->setBody(body: 'Je suis du spam');
        $opinion->setTrashedStatus(status: 'visible');
        $opinion->setTrashedReason(trashedReason: 'reporting.status.spam');
        $opinion->setTrashedAt(trashedAt: new DateTime(datetime: '2018-03-02 00:00:00'));
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
        $opinion->setPosition(position: 1);
    };

    foreach (range(start: 64, end: 67) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-03-01 15:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i . ' non publié à temps');
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType12', class: OpinionType::class));
        };
    }

    foreach (range(start: 68, end: 73) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setUpdatedAt(updatedAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion d hier ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
            $opinion->setPosition(position: 1);
        };
    }

    foreach (range(start: 74, end: 80) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setUpdatedAt(updatedAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTrashedStatus(status: 'visible');
            $opinion->setTrashedReason(trashedReason: 'reporting.status.spam');
            $opinion->setTrashedAt(trashedAt: new DateTime(datetime: '2018-04-20 00:00:00'));
            $opinion->setTitle(title: 'Opinion mis a la corbeille hier ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        };
    }

    foreach (range(start: 81, end: 85) as $i) {
        yield 'opinionMultiConsultationFirstInFirstSection' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 02:00:00'));
            $opinion->setConsultation(consultation: $fixtures->getReference(name: '1stConsultationMultiConsultationStep', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType1stIn1stMultiConsultation', class: OpinionType::class));
        };
    }

    foreach (range(start: 86, end: 95) as $i) {
        yield 'opinionMultiConsultationFirstInSecondSection' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 02:00:00'));
            $opinion->setConsultation(consultation: $fixtures->getReference(name: '1stConsultationMultiConsultationStep', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType2ndIn1stMultiConsultation', class: OpinionType::class));
        };
    }

    foreach (range(start: 96, end: 100) as $i) {
        yield 'opinionMultiConsultationSecondInFirstSection' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 02:00:00'));
            $opinion->setConsultation(consultation: $fixtures->getReference(name: '2ndConsultationMultiConsultationStep', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2018-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTyp2ndIn2ndMultiConsultation', class: OpinionType::class));
        };
    }

    yield 'opinion101' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion101');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'endless', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-01 07:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 07:00:00'));
        $opinion->setTitle(title: 'Opinion endless');
        $opinion->setSlug(slug: 'opinion-endless');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEndless', class: OpinionType::class));
        $opinion->setPosition(position: 1);
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'opinion102' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion102');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'private', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-01 14:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 14:00:00'));
        $opinion->setTitle(title: 'Opinion in private project');
        $opinion->setBody(body: 'Bonjour je suis une opinion dans une étape de consultation d\'un projet privé, et toi à quoi tu joue ?');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user666', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypePrivate', class: OpinionType::class));
    };

    yield 'opinion103' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion103');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'private', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-01 15:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 15:00:00'));
        $opinion->setTitle(title: 'Opinion 2 in private project');
        $opinion->setBody(body: 'Bonjour je suis une autre opinion dans une étape de consultation d\'un projet privé, et toi à quoi tu joues ?');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypePrivate', class: OpinionType::class));
    };

    yield 'opinion104' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion104');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'customAccess', class: Consultation::class));
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-01 16:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-04-01 16:00:00'));
        $opinion->setTitle(title: 'Opinion in project with custom access');
        $opinion->setBody(body: 'Je met des titre en anglais et le reste en français, c\'est pour le lorrrrre.');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeCustomAccess', class: OpinionType::class));
    };

    foreach (range(start: 105, end: 175) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationWithManyOpinions', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion ' . $i . ' parmis tant d\'autres');
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeManyOptions', class: OpinionType::class));
        };
    }

    foreach (range(start: 176, end: 225) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
            $opinion->setCreatedAt(createdAt: (new DateTime(datetime: '2019-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-04-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $opinion->setTitle(title: 'Opinion d hier ' . $i);
            $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
            $opinion->setPosition(position: 1);
        };
    }

    yield 'opinion226' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinion226');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinion->setTitle(title: 'Article visible in the trash');
        $opinion->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 14:00:00'));
        $opinion->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 14:00:00'));
        $opinion->setBody(body: 'I am spam');
        $opinion->setTrashedStatus(status: 'visible');
        $opinion->setTrashedReason(trashedReason: 'reporting.status.spam');
        $opinion->setTrashedAt(trashedAt: new DateTime(datetime: '2018-03-02 00:00:00'));
        $opinion->setAuthor(author: $fixtures->getReference(name: 'english_user', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType6', class: OpinionType::class));
        $opinion->setPosition(position: 1);
    };

    yield 'opinionMultiConsultExportIn1stSect' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionMultiConsultExportIn1stSect');
        $createdAt = new DateTime(datetime: '2020-04-01 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'multiConsult1', class: Consultation::class));
        $opinion->setTitle(title: 'Opinion dans les exports');
        $opinion->setBody(body: '<p>Magni voluptates harum modi tempore quis numquam. Est atque nulla rerum et aut aut fugit.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeFirstInMultiForExport', class: OpinionType::class));
    };

    yield 'opinionMultiConsultExportProposal1' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionMultiConsultExportProposal1');
        $createdAt = new DateTime(datetime: '2020-04-02 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'multiConsult1', class: Consultation::class));
        $opinion->setTitle(title: 'Proposition consultation 1');
        $opinion->setBody(body: '<p>Proposition avec un seul vote favorable.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeFirstInMultiForExport', class: OpinionType::class));
    };

    yield 'opinionMultiConsultExportNew' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionMultiConsultExportNew');
        $createdAt = new DateTime(datetime: '2020-04-03 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'multiConsult1', class: Consultation::class));
        $opinion->setTitle(title: 'New proposition');
        $opinion->setBody(body: '<p>Proposition avec un vote défavorable et un amendement.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeFirstInMultiForExport', class: OpinionType::class));
    };

    yield 'opinionEmailing1' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionEmailing1');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
        $opinion->setTitle(title: 'Bonjuor.');
        $opinion->setBody(body: '<p>Il fait baeu.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser15', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEmailingTypo', class: OpinionType::class));
        $opinion->setPosition(position: 1);
        $createdAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setUpdatedAt(updatedAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'opinionEmailing2' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionEmailing2');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
        $opinion->setTitle(title: 'Au revior.');
        $opinion->setBody(body: '<p>Il fait mohce.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser16', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEmailingTypo', class: OpinionType::class));
        $opinion->setPosition(position: 2);
        $createdAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setUpdatedAt(updatedAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'opinionEmailing3' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionEmailing3');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
        $opinion->setTitle(title: 'Comment allez vuos ?');
        $opinion->setBody(body: '<p>Moi je vias bien.</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser13', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEmailingTypo', class: OpinionType::class));
        $opinion->setPosition(position: 3);
        $createdAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setUpdatedAt(updatedAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'opinionEmailing4' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionEmailing4');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
        $opinion->setTitle(title: 'That\'s just like, your opinion, man.');
        $opinion->setBody(body: '<p>Bon film</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser15', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEmailingLebowski', class: OpinionType::class));
        $opinion->setPosition(position: 4);
        $createdAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setUpdatedAt(updatedAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'opinionEmailing5' => static function (PlatformFixtures $fixtures): Generator {
        $opinion = new Opinion();

        yield $opinion;
        $opinion->setId(id: 'opinionEmailing5');
        $opinion->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
        $opinion->setTitle(title: 'Joel & Ethan Cohen');
        $opinion->setBody(body: '<p>Bon réals</p>');
        $opinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser12', class: User::class));
        $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionTypeEmailingLebowski', class: OpinionType::class));
        $opinion->setPosition(position: 5);
        $createdAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinion->setCreatedAt(createdAt: $createdAt);
        $opinion->setUpdatedAt(updatedAt: $createdAt);
        $opinion->setPublishedAt(publishedAt: $createdAt);
    };
})();
