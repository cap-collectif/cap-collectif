<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\RankingStep;

return (static function (): Generator {
    yield 'rstep1' => static function (PlatformFixtures $fixtures): Generator {
        $rankingStep = new RankingStep();

        yield $rankingStep;
        $rankingStep->setId(id: 'rstep1');
        $rankingStep->setTitle(title: 'Classement des propositions et modifications');
        $rankingStep->setLabel(label: 'Classement');
        $rankingStep->setIsEnabled(isEnabled: true);
        $rankingStep->setStartAt(startAt: new DateTime(datetime: '2015-04-25'));
        $rankingStep->setEndAt(endAt: new DateTime(datetime: '2015-05-25'));
        $rankingStep->setNbOpinionsToDisplay(nbOpinionsToDisplay: 10);
        $rankingStep->setNbVersionsToDisplay(nbVersionsToDisplay: 15);
        $rankingStep->setBody(body: 'Insert Long Text here');
    };

    yield 'rstep2' => static function (PlatformFixtures $fixtures): Generator {
        $rankingStep = new RankingStep();

        yield $rankingStep;
        $rankingStep->setId(id: 'rstep2');
        $rankingStep->setTitle(title: 'Classement');
        $rankingStep->setLabel(label: 'Classement');
        $rankingStep->setIsEnabled(isEnabled: true);
        $rankingStep->setNbOpinionsToDisplay(nbOpinionsToDisplay: 10);
        $rankingStep->setNbVersionsToDisplay(nbVersionsToDisplay: 15);
        $rankingStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $rankingStep->setEndAt(endAt: new DateTime(datetime: '2014-11-20'));
        $rankingStep->setBody(body: 'Insert Long Text here');
    };
})();
