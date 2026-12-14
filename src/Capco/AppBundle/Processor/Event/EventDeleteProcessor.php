<?php

namespace Capco\AppBundle\Processor\Event;

use Capco\AppBundle\Notifier\EventNotifier;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class EventDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EventNotifier $notifier,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $event = json_decode(json: (string) $message->getBody(), associative: true);
        $messages = $this->notifier->onDelete(event: $event);
        $this->logger->info(message: __METHOD__ . ' : ' . var_export(value: $messages, return: true));
        echo 'There are '
            . \count(value: $messages)
            . ' messages sends to administrators and participants.';

        return true;
    }
}
