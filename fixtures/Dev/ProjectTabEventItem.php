<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\ProjectTabEventItem;
use Capco\AppBundle\Entity\ProjectTabEvents;

return (static function (): Generator {
    yield 'projectTabEventItem1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabEventItem = new ProjectTabEventItem();

        yield $projectTabEventItem;
        $projectTabEventItem->setId(id: 'projectTabEventItem1');
        $projectTabEventItem->setProjectTab(projectTab: $fixtures->getReference(name: 'projectTabEventsP1', class: ProjectTabEvents::class));
        $projectTabEventItem->setEvent(event: $fixtures->getReference(name: 'event2', class: Event::class));
        $projectTabEventItem->setPosition(position: 1);
    };

    yield 'projectTabEventItem2' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabEventItem = new ProjectTabEventItem();

        yield $projectTabEventItem;
        $projectTabEventItem->setId(id: 'projectTabEventItem2');
        $projectTabEventItem->setProjectTab(projectTab: $fixtures->getReference(name: 'projectTabEventsP1', class: ProjectTabEvents::class));
        $projectTabEventItem->setEvent(event: $fixtures->getReference(name: 'event1', class: Event::class));
        $projectTabEventItem->setPosition(position: 2);
    };
})();
