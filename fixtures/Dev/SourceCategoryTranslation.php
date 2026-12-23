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
        $sourceCategoryTranslation->setTitle(title: 'Études');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory2Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory2', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Politique');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory3Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory3', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Commerces');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory4Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory4', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Financements');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SourceCategory5Fr' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategoryTranslation = new SourceCategoryTranslation();

        yield $sourceCategoryTranslation;
        $sourceCategoryTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'sourcecategory5', class: TranslatableInterface::class));
        $sourceCategoryTranslation->setTitle(title: 'Transports');
        $sourceCategoryTranslation->setLocale(locale: 'fr-FR');
    };
})();
