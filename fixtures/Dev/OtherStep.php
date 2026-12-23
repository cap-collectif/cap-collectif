<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Steps\OtherStep;

return (static function (): Generator {
    yield 'ostep1' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setId(id: 'ostep1');
        $otherStep->setTitle(title: 'Proposition');
        $otherStep->setLabel(label: 'Proposition');
        $otherStep->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $otherStep->setIsEnabled(isEnabled: true);
        $otherStep->setStartAt(startAt: new DateTime(datetime: '2015-04-25'));
        $otherStep->setEndAt(endAt: new DateTime(datetime: '2015-05-25'));
        $otherStep->setBody(body: 'Insert Long Text here');
    };

    yield 'ostep2' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setId(id: 'ostep2');
        $otherStep->setTitle(title: 'Mettre en place une proposition adaptée à la synthèse');
        $otherStep->setLabel(label: 'Mettre en place une proposition adaptée à la synthèse');
        $otherStep->setIsEnabled(isEnabled: true);
        $otherStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $otherStep->setEndAt(endAt: new DateTime(datetime: '2014-11-20'));
        $otherStep->setBody(body: 'Insert Long Text here');
    };

    yield 'ostep3' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setId(id: 'ostep3');
        $otherStep->setTitle(title: 'À venir une synthèse optimisée');
        $otherStep->setLabel(label: 'À venir une synthèse optimisée');
        $otherStep->setIsEnabled(isEnabled: true);
        $otherStep->setStartAt(startAt: new DateTime(datetime: '2015-10-20'));
        $otherStep->setEndAt(endAt: new DateTime(datetime: '2015-11-20'));
        $otherStep->setBody(body: 'Insert Long Text here');
    };

    yield 'otherStepHiddenWithoutEndDate' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setId(id: 'otherStepHiddenWithoutEndDate');
        $otherStep->setTitle(title: 'Etape caché non publié sans date de fin');
        $otherStep->setLabel(label: 'Etape caché non publié sans date de fin');
        $otherStep->setIsEnabled(isEnabled: false);
        $otherStep->setStartAt(startAt: new DateTime(datetime: '2015-10-20'));
        $otherStep->setEndAt(endAt: null);
        $otherStep->setBody(body: 'Insert Long Text here');
    };

    yield 'ostep4' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setId(id: 'ostep4');
        $otherStep->setTitle(title: 'Etape personnalisée ouverte');
        $otherStep->setLabel(label: 'Etape personnalisée ouverte');
        $otherStep->setIsEnabled(isEnabled: true);
        $otherStep->setStartAt(startAt: new DateTime(datetime: '2024-08-20'));
        $otherStep->setEndAt(endAt: new DateTime(datetime: '9999-11-20'));
        $otherStep->setBody(body: 'Insert Long Text here');
    };
})();
