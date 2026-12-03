<?php

namespace Capco\UserBundle\Security\Core\User;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserEmailProvider implements UserProviderInterface
{
    public function __construct(private readonly UserRepository $userRepository) {}

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = str_starts_with($identifier, 'user:')
            ? $this->userRepository->find(substr($identifier, 5))
            : $this->userRepository->findOneByCanonicalEmail($identifier);

        if (null === $user) {
            throw new UserNotFoundException(sprintf('User with identifier "%s" not found.', $identifier));
        }

        return $user;
    }

    /**
     * @deprecated since Symfony 5.3, use loadUserByIdentifier() instead
     */
    public function loadUserByUsername(string $username): UserInterface
    {
        return $this->loadUserByIdentifier($username);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $refreshedUser = $this->userRepository->find($user->getId());

        if (null === $refreshedUser) {
            throw new UserNotFoundException(sprintf('User with ID "%s" could not be refreshed.', $user->getId()));
        }

        return $refreshedUser;
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }

    /**
     * Returns null instead of throwing an exception when user is not found.
     */
    public function findUser(string $email): ?User
    {
        return $this->userRepository->findOneByCanonicalEmail($email);
    }
}
