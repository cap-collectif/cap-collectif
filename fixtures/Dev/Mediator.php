<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'mediator1' => static function (PlatformFixtures $fixtures): Generator {
        $mediator = new Mediator();

        yield $mediator;
        $mediator->setId(id: 'mediator1');
        $mediator->setUser(user: $fixtures->getReference(name: 'userMediator', class: User::class));
        $mediator->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: AbstractStep::class));
    };
})();
