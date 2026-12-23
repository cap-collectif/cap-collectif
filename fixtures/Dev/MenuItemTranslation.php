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

    yield 'MenuItem1ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem1', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Accueil');
        $menuItemTranslation->setLink(link: '/');
    };

    yield 'MenuItem1en' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem1', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'en-GB');
        $menuItemTranslation->setTitle(title: 'Home');
        $menuItemTranslation->setLink(link: '/');
    };

    yield 'MenuItem2fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem2', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Thèmes');
        $menuItemTranslation->setLink(link: 'themes');
    };

    yield 'MenuItem2ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem2', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Thèmes');
        $menuItemTranslation->setLink(link: 'themes');
    };

    yield 'MenuItem3fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem3', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Projets participatifs');
        $menuItemTranslation->setLink(link: 'projects');
    };

    yield 'MenuItem3ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem3', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Projets participatifs');
        $menuItemTranslation->setLink(link: 'projects');
    };

    yield 'MenuItem5fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem5', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'À propos');
        $menuItemTranslation->setLink(link: '');
    };

    yield 'MenuItem6fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem6', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Contact');
        $menuItemTranslation->setLink(link: 'contact');
    };

    yield 'MenuItem8fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem8', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Charte');
        $menuItemTranslation->setLink(link: 'pages/charte');
    };

    yield 'MenuItem9fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem9', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'FAQ');
    };

    yield 'MenuItem10fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem10', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Comment ça marche');
    };

    yield 'MenuItem11fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem11', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Actualités');
        $menuItemTranslation->setLink(link: 'blog');
    };

    yield 'MenuItem12fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem12', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Évènements');
        $menuItemTranslation->setLink(link: 'events');
    };

    yield 'MenuItem14fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem14', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Liste des inscrits');
        $menuItemTranslation->setLink(link: 'members');
    };

    yield 'MenuItem15fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem15', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Lien externe');
        $menuItemTranslation->setLink(link: 'http://www.google.fr');
    };

    yield 'MenuItem16fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem16', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Développeurs');
        $menuItemTranslation->setLink(link: 'developer');
    };

    yield 'MenuItem5ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem5', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'À propos');
        $menuItemTranslation->setLink(link: '');
    };

    yield 'MenuItem6ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem6', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Contact');
        $menuItemTranslation->setLink(link: 'contact');
    };

    yield 'MenuItem8ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem8', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Charte');
        $menuItemTranslation->setLink(link: 'pages/charte');
    };

    yield 'MenuItem9ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem9', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-In');
        $menuItemTranslation->setTitle(title: 'FAQ');
    };

    yield 'MenuItem10ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem10', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Comment ça marche');
    };

    yield 'MenuItem11ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem11', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Actualités');
        $menuItemTranslation->setLink(link: 'blog');
    };

    yield 'MenuItem12ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem12', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Évènements');
        $menuItemTranslation->setLink(link: 'events');
    };

    yield 'MenuItem14ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem14', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Liste des inscrits');
        $menuItemTranslation->setLink(link: 'members');
    };

    yield 'MenuItem15ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem15', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Lien externe');
        $menuItemTranslation->setLink(link: 'http://www.google.fr');
    };

    yield 'MenuItem16ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem16', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Développeurs');
        $menuItemTranslation->setLink(link: 'developer');
    };
})();
