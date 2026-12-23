<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AppendixType;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\OpinionTypeAppendixType;

return (static function (): Generator {
    yield 'opinionTypeAppendixType1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionTypeAppendixType = new OpinionTypeAppendixType();

        yield $opinionTypeAppendixType;
        $opinionTypeAppendixType->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType1', class: AppendixType::class));
        $opinionTypeAppendixType->setOpinionType(opinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinionTypeAppendixType->setPosition(position: 1);
    };

    yield 'opinionTypeAppendixType2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionTypeAppendixType = new OpinionTypeAppendixType();

        yield $opinionTypeAppendixType;
        $opinionTypeAppendixType->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType2', class: AppendixType::class));
        $opinionTypeAppendixType->setOpinionType(opinionType: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinionTypeAppendixType->setPosition(position: 2);
    };

    yield 'opinionTypeAppendixType3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionTypeAppendixType = new OpinionTypeAppendixType();

        yield $opinionTypeAppendixType;
        $opinionTypeAppendixType->setAppendixType(appendixType: $fixtures->getReference(name: 'appendixType3', class: AppendixType::class));
        $opinionTypeAppendixType->setOpinionType(opinionType: $fixtures->getReference(name: 'opinionType1', class: OpinionType::class));
        $opinionTypeAppendixType->setPosition(position: 3);
    };
})();
