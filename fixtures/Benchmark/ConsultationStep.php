<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\ConsultationStep;

return (static function (): Generator {
    yield 'cstep1' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep1');
        $consultationStep->setTitle(title: 'Collecte des avis');
        $consultationStep->setSlug(slug: 'collect-des-avis');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-40 days', 'now'));
        $consultationStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('now', '+10 days'));
        $consultationStep->setBody(body: $fixtures->faker->text(1000));
    };
})();
