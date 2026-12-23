<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\MenuItemTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'MenuItem1fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem1', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Accueil');
        $menuItemTranslation->setLink(link: '/');
    };

    yield 'MenuItem3fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem3', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Projets participatifs');
        $menuItemTranslation->setLink(link: 'projects');
    };

    yield 'MenuItem12fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem12', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Évènements');
        $menuItemTranslation->setLink(link: 'events');
    };
})();
