<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\MenuItem;
use Capco\AppBundle\Entity\Page;

return (static function (): Generator {
    yield 'MenuItem1' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 1);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem2' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 2);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
        $menuItem->setAssociatedFeatures(associatedFeatures: ['themes']);
    };

    yield 'MenuItem3' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 3);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem5' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 5);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem6' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 1);
        $menuItem->setParent(parent: $fixtures->getReference(name: 'MenuItem5', class: MenuItem::class));
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem8' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setPosition(position: 6);
        $menuItem->setParent(parent: $fixtures->getReference(name: 'MenuItem5', class: MenuItem::class));
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem9' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setPage(page: $fixtures->getReference(name: 'page1', class: Page::class));
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 1);
        $menuItem->setPosition(position: 7);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 2);
    };

    yield 'MenuItem10' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setPage(page: $fixtures->getReference(name: 'page2', class: Page::class));
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 1);
        $menuItem->setPosition(position: 8);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
    };

    yield 'MenuItem11' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 2);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
        $menuItem->setAssociatedFeatures(associatedFeatures: ['blog']);
    };

    yield 'MenuItem12' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setPosition(position: 3);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 1);
        $menuItem->setAssociatedFeatures(associatedFeatures: ['calendar']);
    };

    yield 'MenuItem14' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setAssociatedFeatures(associatedFeatures: ['members_list']);
        $menuItem->setPosition(position: 2);
        $menuItem->setMenu(menu: 1);
        $menuItem->setParent(parent: $fixtures->getReference(name: 'MenuItem5', class: MenuItem::class));
    };

    yield 'MenuItem15' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 1);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 1);
        $menuItem->setPosition(position: 3);
        $menuItem->setMenu(menu: 1);
        $menuItem->setParent(parent: $fixtures->getReference(name: 'MenuItem5', class: MenuItem::class));
    };

    yield 'MenuItem16' => static function (PlatformFixtures $fixtures): Generator {
        $menuItem = new MenuItem();

        yield $menuItem;
        $menuItem->setIsEnabled(isEnabled: 1);
        $menuItem->setIsDeletable(isDeletable: 0);
        $menuItem->setIsFullyModifiable(isFullyModifiable: 0);
        $menuItem->setAssociatedFeatures(associatedFeatures: ['developer_documentation']);
        $menuItem->setPosition(position: 8);
        $menuItem->setParent(parent: null);
        $menuItem->setMenu(menu: 2);
    };
})();
