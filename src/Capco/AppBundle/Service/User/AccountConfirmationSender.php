<?php

namespace Capco\AppBundle\Service\User;

use Capco\AppBundle\Notifier\UserNotifier;
use Capco\UserBundle\Entity\User;

class AccountConfirmationSender
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function sendIfNeeded(User $user): void
    {
        if ($user->isEmailConfirmed()) {
            return;
        }

        $emailConfirmationSentAt = $user->getEmailConfirmationSentAt();
        if (
            $emailConfirmationSentAt
            && $emailConfirmationSentAt > (new \DateTime())->modify(modifier: '-1 minutes')
        ) {
            return;
        }

        $this->notifier->sendConfirmationEmailMessage(user: $user);
        $user->setEmailConfirmationSentAt(date: new \DateTime());
    }
}
