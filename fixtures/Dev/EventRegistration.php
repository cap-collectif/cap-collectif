<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventRegistration;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 50) as $i) {
        yield 'eventRegistration' . $i => static function (PlatformFixtures $fixtures): Generator {
            $eventRegistration = new EventRegistration();

            yield $eventRegistration;
            $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event1', class: Event::class));
            $eventRegistration->setUsername(username: $fixtures->faker->username());
            $eventRegistration->setEmail(email: $fixtures->faker->email());
            $eventRegistration->setPrivate(private: false);
            $eventRegistration->setConfirmed(confirmed: true);
        };
    }

    yield 'eventRegistration51' => static function (PlatformFixtures $fixtures): Generator {
        $eventRegistration = new EventRegistration();

        yield $eventRegistration;
        $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event1', class: Event::class));
        $eventRegistration->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $eventRegistration->setPrivate(private: false);
        $eventRegistration->setConfirmed(confirmed: true);
    };

    yield 'eventRegistration52' => static function (PlatformFixtures $fixtures): Generator {
        $eventRegistration = new EventRegistration();

        yield $eventRegistration;
        $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event3', class: Event::class));
        $eventRegistration->setUser(user: $fixtures->getReference(name: 'user3', class: User::class));
        $eventRegistration->setPrivate(private: false);
        $eventRegistration->setConfirmed(confirmed: true);
    };

    yield 'eventRegistration53' => static function (PlatformFixtures $fixtures): Generator {
        $eventRegistration = new EventRegistration();

        yield $eventRegistration;
        $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event4', class: Event::class));
        $eventRegistration->setUser(user: $fixtures->getReference(name: 'user520', class: User::class));
        $eventRegistration->setPrivate(private: false);
        $eventRegistration->setConfirmed(confirmed: true);
    };

    yield 'eventRegistration54' => static function (PlatformFixtures $fixtures): Generator {
        $eventRegistration = new EventRegistration();

        yield $eventRegistration;
        $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event4', class: Event::class));
        $eventRegistration->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $eventRegistration->setPrivate(private: false);
        $eventRegistration->setConfirmed(confirmed: true);
    };

    yield 'eventRegistration55' => static function (PlatformFixtures $fixtures): Generator {
        $eventRegistration = new EventRegistration();

        yield $eventRegistration;
        $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event4', class: Event::class));
        $eventRegistration->setPrivate(private: false);
        $eventRegistration->setConfirmed(confirmed: true);
        $eventRegistration->setUsername(username: 'Jpec');
        $eventRegistration->setEmail(email: 'jpec@benkyou.com');
    };

    foreach (range(start: 56, end: 70) as $i) {
        yield 'eventRegistration' . $i => static function (PlatformFixtures $fixtures): Generator {
            $eventRegistration = new EventRegistration();

            yield $eventRegistration;
            $eventRegistration->setEvent(event: $fixtures->getReference(name: 'event16', class: Event::class));
            $eventRegistration->setUsername(username: $fixtures->faker->username());
            $eventRegistration->setEmail(email: $fixtures->faker->email());
            $eventRegistration->setPrivate(private: false);
            $eventRegistration->setConfirmed(confirmed: true);
        };
    }
})();
