<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\MediatorParticipantStep;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'mPs1' => static function (PlatformFixtures $fixtures): Generator {
        $mediatorParticipantStep = new MediatorParticipantStep();

        yield $mediatorParticipantStep;
        $mediatorParticipantStep->setId(id: 'mPs1');
        $mediatorParticipantStep->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $mediatorParticipantStep->setMediator(mediator: $fixtures->getReference(name: 'mediator1', class: Mediator::class));
        $mediatorParticipantStep->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'mPs2' => static function (PlatformFixtures $fixtures): Generator {
        $mediatorParticipantStep = new MediatorParticipantStep();

        yield $mediatorParticipantStep;
        $mediatorParticipantStep->setId(id: 'mPs2');
        $mediatorParticipantStep->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $mediatorParticipantStep->setMediator(mediator: $fixtures->getReference(name: 'mediator1', class: Mediator::class));
        $mediatorParticipantStep->setParticipant(participant: $fixtures->getReference(name: 'participant2', class: Participant::class));
    };
})();
