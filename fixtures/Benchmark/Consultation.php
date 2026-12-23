<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Steps\ConsultationStep;

return (static function (): Generator {
    yield 'typeDefault' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'typeDefault');
        $consultation->setTitle(title: 'Défaut');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep1', class: ConsultationStep::class));
        $consultation->setSlug(slug: 'c-default');
    };
})();
