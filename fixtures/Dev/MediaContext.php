<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Context;

return (static function (): Generator {
    yield 'MediaContext1' => static function (PlatformFixtures $fixtures): Generator {
        $context = new Context();

        yield $context;
        $context->setId(id: 'default');
        $context->setName(name: 'Default');
        $context->setEnabled(enabled: true);
    };

    yield 'MediaContext2' => static function (PlatformFixtures $fixtures): Generator {
        $context = new Context();

        yield $context;
        $context->setId(id: 'sources');
        $context->setName(name: 'Sources');
        $context->setEnabled(enabled: true);
    };
})();
