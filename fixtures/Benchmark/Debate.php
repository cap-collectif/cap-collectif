<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;

return (static function (): Generator {
    yield 'debateCannabis' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateCannabis');
    };
})();
