<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\MenuItem;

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
})();
