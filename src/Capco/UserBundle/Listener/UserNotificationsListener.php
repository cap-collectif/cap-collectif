<?php

namespace Capco\UserBundle\Listener;

use Capco\AppBundle\Entity\UserNotificationsConfiguration;
use Capco\UserBundle\Util\TokenGenerator;

class UserNotificationsListener
{
    public function __construct(
        private readonly TokenGenerator $tokenGenerator
    ) {}

    public function prePersist(UserNotificationsConfiguration $userNotificationsConfiguration)
    {
        if (!$userNotificationsConfiguration->getUnsubscribeToken()) {
            $userNotificationsConfiguration->setUnsubscribeToken(
                unsubscribeToken: $this->tokenGenerator->generateToken()
            );
        }
    }
}
