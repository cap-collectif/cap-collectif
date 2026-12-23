<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Category;
use Capco\AppBundle\Entity\Context;

return (static function (): Generator {
    yield 'MediaCategory1' => static function (PlatformFixtures $fixtures): Generator {
        $category = new Category();

        yield $category;
        $category->setName(name: 'root');
        $category->setEnabled(enabled: true);
        $category->setContext(context: $fixtures->getReference(name: 'MediaContext1', class: Context::class));
    };

    yield 'MediaCategory2' => static function (PlatformFixtures $fixtures): Generator {
        $category = new Category();

        yield $category;
        $category->setName(name: 'sources');
        $category->setEnabled(enabled: true);
        $category->setContext(context: $fixtures->getReference(name: 'MediaContext2', class: Context::class));
    };
})();
