<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'event' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $event = new Event();

            yield $event;
            $event->setId(id: 'event' . $i);
            $event->setEnabled(enabled: true);
            $event->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-20 days', '+20 days'));
            $event->setEndAt(endAt: $fixtures->faker->dateTimeBetween('-10 days', '+30 days'));
            $event->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
            $event->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
            $event->setAuthor(author: $fixtures->getReference(name: 'user' . $fixtures->faker->numberBetween(int1: 1, int2: 3), class: User::class));
            $event->setAddress(address: '25, rue Claude Tillier');
            $event->setCity(city: 'Paris');
            $event->setGuestListEnabled(guestListEnabled: true);
            $event->setLat(lat: '48.84' . $fixtures->faker->numberBetween(int1: 1000, int2: 9999));
            $event->setLng(lng: '2.29' . $fixtures->faker->numberBetween(int1: 1000, int2: 9999));
            $event->addProject(project: $fixtures->getReference(name: 'project1', class: Project::class));
        };
    }
})();
