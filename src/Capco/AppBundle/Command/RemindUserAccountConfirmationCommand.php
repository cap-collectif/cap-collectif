<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RemindUserAccountConfirmationCommand extends Command
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly Manager $toggleManager,
        private readonly Publisher $publisher,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:remind-user-account-confirmation')->setDescription(
            description: 'Remind users by email to confim their account'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$this->toggleManager->isActive(name: 'remind_user_account_confirmation')) {
            $this->logger->warning(
                message: self::class . ': remind_user_account_confirmation feature toggle is not active.'
            );

            return 0;
        }

        $userIds = $this->userRepository->foundUnconfirmedUsersInTheLast24Hours();
        foreach ($userIds as $id) {
            $user = $this->userRepository->find(id: $id);
            $email = $user->getEmail();
            if ($email && filter_var(value: $email, filter: \FILTER_VALIDATE_EMAIL)) {
                $message = new Message(body: json_encode(value: ['userId' => $user->getId()]));
                $this->publisher->publish(
                    messageType: CapcoAppBundleMessagesTypes::USER_EMAIL_REMINDER,
                    message: $message
                );
            } else {
                $this->logger->warning(
                    message: self::class . ": User with id: {$user->getId}() doesn't have a valid email"
                );
            }

            // We make sure that we don't spam the user with another reminder
            $user->setRemindedAccountConfirmationAfter24Hours(remindedAccountConfirmationAfter24Hours: true);
            $this->entityManager->flush();
        }

        $output->writeln(messages: sprintf('%d user(s) reminded.', \count(value: $userIds)));

        return 0;
    }
}
