<?php

namespace Capco\AppBundle\Processor\Mediator;

use Capco\AppBundle\Notifier\Mediator\MediatorNotifier;
use Capco\AppBundle\Repository\MediatorRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class MediatorProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly MediatorNotifier $notifier,
        private readonly MediatorRepository $mediatorRepository,
        private readonly ParticipantRepository $participantRepository
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        if (!$json['canBeProcessed']) {
            return false;
        }

        $mediatorId = $json['mediatorId'];
        $participantId = $json['participantId'];
        $mediator = $this->mediatorRepository->find(id: $mediatorId);
        if (!$mediator) {
            throw new \RuntimeException(message: 'Unable to find mediator with id : ' . $mediatorId);
        }

        $participant = $this->participantRepository->find(id: $participantId);
        if (!$participant) {
            throw new \RuntimeException(message: 'Unable to find participant with id : ' . $participantId);
        }

        $this->notifier->onMediatorAddNewParticipant(mediator: $mediator, participant: $participant);

        return true;
    }
}
