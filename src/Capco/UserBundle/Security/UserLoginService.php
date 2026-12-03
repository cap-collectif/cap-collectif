<?php

namespace Capco\UserBundle\Security;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategyInterface;

class UserLoginService
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestStack $requestStack,
        private readonly UserChecker $userChecker,
        private readonly SessionAuthenticationStrategyInterface $sessionStrategy
    ) {}

    /**
     * Programmatically log in a user without requiring password authentication.
     *
     * This is used after:
     * - Email confirmation
     * - Password reset
     * - Token-based authentication
     * - Organization invitation acceptance
     */
    public function loginUser(string $firewallName, UserInterface $user): void
    {
        $this->userChecker->checkPreAuth($user);

        $token = new UsernamePasswordToken(
            $user,
            $firewallName,
            $user->getRoles()
        );

        $request = $this->requestStack->getCurrentRequest();
        if (null !== $request) {
            $this->sessionStrategy->onAuthentication($request, $token);
        }

        $this->tokenStorage->setToken($token);

        $sessionKey = '_security_' . $firewallName;
        $this->requestStack->getSession()->set($sessionKey, serialize($token));
    }
}
