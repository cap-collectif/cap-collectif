<?php

namespace Capco\AppBundle\Processor\Argument;

use Capco\AppBundle\Notifier\ArgumentNotifier;
use Capco\AppBundle\Repository\ArgumentRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ArgumentUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ArgumentRepository $argumentRepository,
        private readonly ArgumentNotifier $argumentNotifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $argument = $this->argumentRepository->find(id: $json['argumentId']);
        if (!$argument) {
            throw new \RuntimeException(message: 'Unable to find argument with id : ' . $json['argumentId']);
        }
        $this->argumentNotifier->onUpdate(argument: $argument);

        return true;
    }
}
