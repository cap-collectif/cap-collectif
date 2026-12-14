<?php

namespace Capco\AppBundle\Processor\User;

use Capco\AppBundle\Notifier\UserNotifier;
use Capco\UserBundle\Repository\UserRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class UserEmailReminderProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly UserNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $user = $this->repository->find(id: $json['userId']);
        if (!$user) {
            throw new \RuntimeException(message: 'Unable to find user with id : ' . $json['userId']);
        }

        $this->notifier->remingAccountConfirmation(user: $user);

        return true;
    }
}
