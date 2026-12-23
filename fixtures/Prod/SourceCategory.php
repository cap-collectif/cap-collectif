<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SourceCategory;

return (static function (): Generator {
    yield 'sourcecategory1' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory1');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory2' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory2');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory3' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory3');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory4' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory4');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory5' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory5');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory6' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory6');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory7' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory7');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory8' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory8');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory9' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory9');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory10' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory10');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'sourcecategory11' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory11');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };
})();
