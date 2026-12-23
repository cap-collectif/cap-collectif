<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AppendixType;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionAppendix;

return (static function (): Generator {
    yield 'opinionAppendix1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '1');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType1', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Motifs 1');
    };

    yield 'opinionAppendix2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '2');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType2', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Impacts 1');
    };

    yield 'opinionAppendix3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '3');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion58', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType1', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Motifs 2');
    };

    yield 'opinionAppendix4' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '4');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion58', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType2', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Les impacts 2');
    };

    yield 'opinionAppendix5' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '5');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType1', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Motifs 3');
    };

    yield 'opinionAppendix6' => static function (PlatformFixtures $fixtures): Generator {
        $opinionAppendix = new OpinionAppendix();

        yield $opinionAppendix;
        $opinionAppendix->setId(id: '6');
        $opinionAppendix->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
        $opinionAppendix->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType2', class: AppendixType::class));
        $opinionAppendix->setBody(body: 'Les impacts 3');
    };
})();
