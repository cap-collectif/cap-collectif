<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AppendixType;

return (static function (): Generator {
    yield 'appendixType1' => static function (PlatformFixtures $fixtures): Generator {
        $appendixType = new AppendixType();

        yield $appendixType;
        $appendixType->setId(id: '1');
        $appendixType->setTitle(title: 'Exposé des motifs');
        $appendixType->setHelpText(helpText: 'Rentrez ici l\'exposé des motifs.');
    };

    yield 'appendixType2' => static function (PlatformFixtures $fixtures): Generator {
        $appendixType = new AppendixType();

        yield $appendixType;
        $appendixType->setId(id: '2');
        $appendixType->setTitle(title: 'Étude d\'impact');
        $appendixType->setHelpText(helpText: 'Rentrez ici l\'étude d\'impact.');
    };

    yield 'appendixType3' => static function (PlatformFixtures $fixtures): Generator {
        $appendixType = new AppendixType();

        yield $appendixType;
        $appendixType->setId(id: '3');
        $appendixType->setTitle(title: 'Exposé des mensonges');
        $appendixType->setHelpText(helpText: 'Rentrez ici un peu de vérité.');
    };
})();
