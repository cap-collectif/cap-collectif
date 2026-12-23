<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\Interfaces\Author;

return (static function (): Generator {
    yield 'evComment1' => static function (PlatformFixtures $fixtures): Generator {
        $eventComment = new EventComment();

        yield $eventComment;
        $eventComment->setId(id: 'eventComment1');
        $eventComment->setEvent(Event: $fixtures->getReference(name: 'event2', class: Event::class));
        $eventComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
        $eventComment->setBody(body: 'Commentaire n°1');
        $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: '+ 1 days');
        $eventComment->setPublishedAt(publishedAt: $publishedAt);
        $eventComment->setCreatedAt(value: $publishedAt);
        $eventComment->setUpdatedAt(value: $publishedAt);
        $eventComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    foreach (range(start: 2, end: 19) as $i) {
        yield 'evComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $eventComment = new EventComment();

            yield $eventComment;
            $eventComment->setId(id: 'eventComment' . $i);
            $eventComment->setEvent(Event: $fixtures->getReference(name: 'event1', class: Event::class));
            $eventComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
            $eventComment->setBody(body: 'Commentaire n°' . $i);
            $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days");
            $eventComment->setPublishedAt(publishedAt: $publishedAt);
            $eventComment->setCreatedAt(value: $publishedAt);
            $eventComment->setUpdatedAt(value: $publishedAt);
            $eventComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 20, end: 29) as $i) {
        yield 'evComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $eventComment = new EventComment();

            yield $eventComment;
            $eventComment->setId(id: 'eventComment' . $i);
            $eventComment->setEvent(Event: $fixtures->getReference(name: 'event2', class: Event::class));
            $eventComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
            $eventComment->setBody(body: 'Commentaire n°' . $i);
            $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days");
            $eventComment->setPublishedAt(publishedAt: $publishedAt);
            $eventComment->setCreatedAt(value: $publishedAt);
            $eventComment->setUpdatedAt(value: $publishedAt);
            $eventComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 30, end: 49) as $i) {
        yield 'evComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $eventComment = new EventComment();

            yield $eventComment;
            $eventComment->setId(id: 'eventComment' . $i);
            $eventComment->setEvent(Event: $fixtures->getReference(name: 'event3', class: Event::class));
            $eventComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
            $eventComment->setBody(body: 'Commentaire n°' . $i);
            $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days");
            $eventComment->setPublishedAt(publishedAt: $publishedAt);
            $eventComment->setCreatedAt(value: $publishedAt);
            $eventComment->setUpdatedAt(value: $publishedAt);
            $eventComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    yield 'evComment50' => static function (PlatformFixtures $fixtures): Generator {
        $eventComment = new EventComment();

        yield $eventComment;
        $eventComment->setId(id: 'eventComment50');
        $eventComment->setEvent(Event: $fixtures->getReference(name: 'event1', class: Event::class));
        $eventComment->setAuthor(author: $fixtures->getReference(name: 'user3', class: Author::class));
        $eventComment->setBody(body: 'Commentaire n°50');
        $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: '+ 50 days');
        $eventComment->setPublishedAt(publishedAt: $publishedAt);
        $eventComment->setCreatedAt(value: $publishedAt);
        $eventComment->setUpdatedAt(value: $publishedAt);
        $eventComment->setModerationStatus(moderationStatus: 'APPROVED');
    };
})();
