<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SourceCategory;

return (static function (): Generator {
    yield 'SourceCategory1' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory1');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory2' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory2');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory3' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory3');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory4' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory4');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory5' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory5');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory6' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory6');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory7' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory7');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory8' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory8');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory9' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory9');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory10' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory10');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };

    yield 'SourceCategory11' => static function (PlatformFixtures $fixtures): Generator {
        $sourceCategory = new SourceCategory();

        yield $sourceCategory;
        $sourceCategory->setId(id: 'sourcecategory11');
        $sourceCategory->setIsEnabled(isEnabled: true);
    };
})();
