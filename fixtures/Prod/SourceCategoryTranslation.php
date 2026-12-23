<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SourceCategoryTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'SourceCategory1Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory1', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Articles de presse');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory2Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory2', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Billet de blog');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory3Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory3', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Article scientifique');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory4Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory4', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Thèse / Mémoire');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory5Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory5', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Rapport / Étude');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory6Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory6', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Document audiovisuel / iconographique');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory7Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory7', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Document cartographique');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory8Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory8', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Lois et règlements');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory9Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory9', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Manuel / Guide');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory10Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory10', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Site internet');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory11Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory11', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Autre');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };
})();
