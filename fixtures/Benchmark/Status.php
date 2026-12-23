<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'status1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status1');
        $status->setName(name: 'En cours');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'status2' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status2');
        $status->setName(name: 'Approuvé');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };
})();
