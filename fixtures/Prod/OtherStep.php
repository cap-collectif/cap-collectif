<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\OtherStep;

return (static function (): Generator {
    yield 'cstep2' => static function (PlatformFixtures $fixtures): Generator {
        $otherStep = new OtherStep();

        yield $otherStep;
        $otherStep->setTitle(title: 'Etape personnalisée');
        $otherStep->setLabel(label: 'Etape personnalisée');
        $otherStep->setIsEnabled(isEnabled: true);
        $otherStep->setStartAt(startAt: new DateTime(datetime: 'now'));
        $otherStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('now', '+10days'));
        $otherStep->setBody(body: '<p> Choisissez dans l’administration les différentes étapes qui constituent votre projet. Voici les étapes de base à utiliser par projet participatif :</p><p><b>Étapes d\'une consultation</b> <ul> <li> étape de consultation (créer une structure au préalable)</li><li> étape de synthèse</li><li> étape de classement</li></ul><b>Étapes d\'un budget participatif, d\'un appel à projets, d\'interpellations oud\'uneboite à idées</b><ul><li> étape de dépôt (créer un formulaire au préalable) </li><li> étape de sélection </li></ul><b>Étapes d\'un questionnaire</b><ul><li>étape de questionnaire (créer unquestionnaire au préalable)</li></ul><b>Étapes pour toutes les applications</b><ul><li>étape de présentation</li></ul></p>');
    };
})();
