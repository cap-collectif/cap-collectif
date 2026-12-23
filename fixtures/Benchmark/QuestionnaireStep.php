<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;

return (static function (): Generator {
    yield 'questionnaireStep1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnaireStep1');
        $questionnaireStep->setTitle(title: 'questionnaire-step-1');
        $questionnaireStep->setSlug(slug: 'questionnaire-step-1');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setBody(body: $fixtures->faker->text(1000));
        $questionnaireStep->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-40 days', 'now'));
        $questionnaireStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('+3 days', '+10 days'));
    };
})();
