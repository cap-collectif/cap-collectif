<?php

namespace Capco\UserBundle\Listener;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserPasswordHasher;

class UserPasswordHashListener
{
    public function __construct(
        private readonly UserPasswordHasher $passwordHasher
    ) {}

    public function prePersist(User $user): void
    {
        $this->passwordHasher->hashPasswordIfNeeded(user: $user);
    }

    public function preFlush(User $user): void
    {
        // Hash before Doctrine computes changes because plainPassword is not mapped.
        $this->passwordHasher->hashPasswordIfNeeded(user: $user);
    }
}
