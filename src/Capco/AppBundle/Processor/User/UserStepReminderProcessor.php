<?php

namespace Capco\AppBundle\Processor\User;

use Capco\AppBundle\Notifier\UserNotifier;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class UserStepReminderProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly UserNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        $this->notifier->remindingEmailConfirmationBeforeStepEnd(
            email: $json['email'],
            username: $json['username'],
            urlConfirmation: $json['confirmationUrl'],
            projectTitle: $json['projectTitle']
        );

        return true;
    }
}
