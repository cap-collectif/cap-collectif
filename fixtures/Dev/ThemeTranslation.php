<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ThemeTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'theme1fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme1', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Immobilier');
        $themeTranslation->setTeaser(teaser: 'Secteur commercial qui a trait à la construction, la vente, la location de maisons ou d\'appartements.');
        $themeTranslation->setBody(body: 'L\'immobilier est un terme définissant et incluant toute activité commerciale ou privée ayant trait aux biens immobiliers. Le terme désigne communément les activités de gestion et transaction s\'opérant sur ces biens, mais il touche également de nombreuses activités connexes telles que : le logement, la construction, la promotion, le conseil, l\'urbanisme, l\'architecture, la gérance, etc. Le droit et la finance sont des domaines d\'activité indispensables au fonctionnement du marché de l\'immobilier.');
    };

    yield 'theme2fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme2', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Justice');
        $themeTranslation->setTeaser(teaser: 'La justice est un principe philosophique, juridique et moral…');
        $themeTranslation->setBody(body: 'La justice est un principe philosophique, juridique et moral fondamental : suivant ce principe, les actions humaines doivent être approuvées ou rejetées en fonction de leur mérite au regard de la morale (le bien), du droit, de la vertu ou de tout autre norme de jugement des comportements. Quoique la justice soit un principe à portée universelle, ce qui est considéré comme juste varie grandement suivant les cultures. La justice est un idéal souvent jugé fondamental pour la vie sociale et la civilisation.');
    };

    yield 'theme3fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme3', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Transport');
        $themeTranslation->setTeaser(teaser: 'Le transport est le déplacement d\'objets, de marchandises, ou d\'individus');
        $themeTranslation->setBody(body: 'Le transport est le déplacement d\'objets, de marchandises, ou d\'individus (humains ou animaux) d\'un endroit à un autre. Les modes de transport incluent l\'aviation, le chemin de fer, le transport routier, le transport maritime, le transport par câble, l\'acheminement par pipe-line et le transport spatial. Le mode dépend également du type de véhicule ou d\'infrastructure utilisé. Les moyens de transport peuvent inclure les véhicules à propulsion humaine, l\'automobile, la moto, le scooter, le bus, le métro, le tramway, le train, le camion, la marche à pied, l\'ascenseur, l\'hélicoptère, le bateau ou l\'avion, etc. Le type de transport peut se caractériser par son appartenance au secteur public ou privé.');
    };

    yield 'theme4fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme4', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Thème vide');
        $themeTranslation->setTeaser(teaser: 'C\'est le désert par ici');
        $themeTranslation->setBody(body: 'Et oui c\'est vide tu t\'attendais à quoi ?');
    };

    yield 'theme1en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme1', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Immobilier in english');
        $themeTranslation->setTeaser(teaser: 'You know, we sell stuff and house');
        $themeTranslation->setBody(body: 'Yeah that\'s good, come buy my house');
    };

    yield 'theme2en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme2', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Justice in english');
        $themeTranslation->setTeaser(teaser: 'Justice for the peuple');
        $themeTranslation->setBody(body: 'Justice is good, I think ?');
    };

    yield 'theme3en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme3', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Transport in english');
        $themeTranslation->setTeaser(teaser: 'Moving things like a bawss');
        $themeTranslation->setBody(body: 'TCP? UDP?');
    };

    yield 'theme4en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme4', class: TranslatableInterface::class));
        $themeTranslation->setTitle(title: 'Thème vide in english');
        $themeTranslation->setTeaser(teaser: 'Is anybody here?');
        $themeTranslation->setBody(body: 'Come on guy, that\'s empty. Schweppes, what did you expect?');
    };
})();
