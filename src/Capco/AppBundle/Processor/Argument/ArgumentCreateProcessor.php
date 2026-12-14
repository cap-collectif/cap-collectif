<?php

namespace Capco\AppBundle\Processor\Argument;

use Capco\AppBundle\Notifier\ArgumentNotifier;
use Capco\AppBundle\Repository\ArgumentRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ArgumentCreateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ArgumentRepository $repository,
        private readonly ArgumentNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['argumentId'];
        $argument = $this->repository->find(id: $id);
        if (!$argument) {
            throw new \RuntimeException(message: 'Unable to find argument with id : ' . $id);
        }

        $this->notifier->onCreation(argument: $argument);

        return true;
    }
}
