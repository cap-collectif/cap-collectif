<?php

namespace Capco\UserBundle\Security;

use Capco\UserBundle\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserPasswordHasher
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public function hashPasswordIfNeeded(User $user): void
    {
        if (null !== $user->getPlainPassword()) {
            $hashedPassword = $this->passwordHasher->hashPassword($user, $user->getPlainPassword());
            $user->setPassword(password: $hashedPassword);
            $user->eraseCredentials();
        }
    }
}
