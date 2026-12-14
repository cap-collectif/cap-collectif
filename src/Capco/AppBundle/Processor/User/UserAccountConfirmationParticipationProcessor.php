<?php

namespace Capco\AppBundle\Processor\User;

use Capco\AppBundle\Notifier\UserNotifier;
use Capco\UserBundle\Repository\UserRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class UserAccountConfirmationParticipationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly UserNotifier $notifier,
        private readonly UserRepository $userRepository
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['userId'];
        $user = $this->userRepository->find(id: $id);
        if (!$user) {
            throw new \RuntimeException(message: 'Unable to find user with id : ' . $id);
        }

        $this->notifier->onAccountConfirmationParticipation(user: $user);

        return true;
    }
}
