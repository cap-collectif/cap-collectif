<?php

namespace Capco\UserBundle\Security;

use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && !$user->isEnabled()) {
            $exception = new DisabledException(message: 'User account is disabled.');
            $exception->setUser(user: $user);

            throw $exception;
        }
    }

    public function checkPostAuth(UserInterface $user): void {}
}
