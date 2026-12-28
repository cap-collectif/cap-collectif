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

    yield 'MenuItem2fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem2', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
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

    yield 'MenuItem11fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem11', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Actualités');
    };

    yield 'MenuItem12fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem12', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Évènements');
        $menuItemTranslation->setLink(link: 'events');
    };

    yield 'MenuItem13fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem13', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Articles');
        $menuItemTranslation->setLink(link: 'blog');
    };

    yield 'MenuItem14fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem14', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Liste des inscrits');
        $menuItemTranslation->setLink(link: 'members');
    };

    yield 'MenuItem16fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem16', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Développeurs');
        $menuItemTranslation->setLink(link: 'developer');
    };

    yield 'MenuItem1ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem1', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Accueil');
        $menuItemTranslation->setLink(link: '/');
    };

    yield 'MenuItem2ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem2', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Thèmes');
        $menuItemTranslation->setLink(link: 'themes');
    };

    yield 'MenuItem3ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem3', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Projets participatifs');
        $menuItemTranslation->setLink(link: 'projects');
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

    yield 'MenuItem11ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem11', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Actualités');
    };

    yield 'MenuItem12ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem12', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Évènements');
        $menuItemTranslation->setLink(link: 'events');
    };

    yield 'MenuItem13ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem13', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Articles');
        $menuItemTranslation->setLink(link: 'blog');
    };

    yield 'MenuItem14ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem14', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Liste des inscrits');
        $menuItemTranslation->setLink(link: 'members');
    };

    yield 'MenuItem16ur' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem16', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'ur-IN');
        $menuItemTranslation->setTitle(title: 'Développeurs');
        $menuItemTranslation->setLink(link: 'developer');
    };

    yield 'MenuItem17fr' => static function (PlatformFixtures $fixtures): Generator {
        $menuItemTranslation = new MenuItemTranslation();

        yield $menuItemTranslation;
        $menuItemTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'MenuItem17', class: TranslatableInterface::class));
        $menuItemTranslation->setLocale(locale: 'fr-FR');
        $menuItemTranslation->setTitle(title: 'Besoin d\'aide ?');
        $menuItemTranslation->setLink(link: 'https://aide-utilisateurs.helpscoutdocs.com');
    };

    $englishTitles = [
        'MenuItem1' => 'Home',
        'MenuItem2' => 'Themes',
        'MenuItem3' => 'Participatory projects',
        'MenuItem5' => 'About',
        'MenuItem6' => 'Contact',
        'MenuItem8' => 'Participation rules',
        'MenuItem11' => 'News',
        'MenuItem12' => 'Events',
        'MenuItem13' => 'Articles',
        'MenuItem14' => 'Members list',
        'MenuItem16' => 'Developers',
        'MenuItem17' => 'Need help?',
    ];

    foreach ($englishTitles as $name => $title) {
        yield "{$name}en" => static function (PlatformFixtures $fixtures) use ($name, $title): Generator {
            $translation = new MenuItemTranslation();

            yield $translation;
            $french = $fixtures->getReference(name: "{$name}fr", class: MenuItemTranslation::class);
            $translation->setTranslatable(translatable: $french->getTranslatable());
            $translation->setLocale(locale: 'en-GB');
            $translation->setTitle(title: $title);
            $translation->setLink(link: $french->getLink());
        };
    }
})();
