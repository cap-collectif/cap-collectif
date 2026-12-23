<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\PresentationStep;

return (static function (): Generator {
    yield 'cstep1' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setTitle(title: 'Introduction');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-40 days', 'now'));
        $presentationStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('-10days', 'now'));
        $presentationStep->setBody(body: '<p> L\'étape de présentation est généralement la première étape de chaque projet participatif d\'une plateforme contenant plusieurs projets participatifs. Elle est essentiellement composée d\'une zone de texte dont l\'objectif est de présenter le projet participatif. L\'étape de présentation se différencie d\'une étape personnalisée (étape générique ne contenant que du texte) grâce à l\'affichage sous le texte d\'introduction des actualités et événements qui ont été liés au projet lors de leur création. On trouve également la liste des participants au projet.</p>');
    };
})();
