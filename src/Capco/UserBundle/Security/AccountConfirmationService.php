<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security;

use Capco\AppBundle\Manager\AccountContributionPublisher;
use Capco\AppBundle\Message\PublishAccountContributions;
use Capco\UserBundle\DTO\AccountConfirmationResult;
use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class AccountConfirmationService
{
    public function __construct(
        private readonly AccountContributionPublisher $contributions,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger,
    ) {}

    /** The caller holds the user lock and flushes the changes in its transaction. */
    public function confirm(User $user): AccountConfirmationResult
    {
        if ($user->isEmailConfirmed()) {
            return new AccountConfirmationResult();
        }

        $confirmation = $this->contributions->snapshot(user: $user);
        $user->setEnabled(enabled: true);
        $user->setConfirmationToken(confirmationToken: null);
        $user->setConfirmedAccountAt(confirmedAccountAt: new \DateTime());

        return $confirmation;
    }

    public function publishAfterCommit(AccountConfirmationResult $confirmation): void
    {
        foreach ($confirmation->publications as $message) {
            $this->publishOrRetry(message: $message);
        }
    }

    private function publishOrRetry(PublishAccountContributions $message): void
    {
        try {
            $this->contributions->publish(message: $message);

            return;
        } catch (\Throwable $error) {
            $this->logger->warning(message: 'Retrying publication after account confirmation.', context: ['exception' => $error]);
        }

        try {
            $this->bus->dispatch(message: $message);
        } catch (\Throwable $dispatchError) {
            $this->logger->error(message: 'Could not schedule publication after account confirmation.', context: [
                'userId' => $message->userId,
                'proposalId' => $message->proposalId,
                'exception' => $dispatchError,
            ]);
        }
    }
}
