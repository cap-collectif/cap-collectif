<?php

namespace Capco\UserBundle\Authenticator\Token;

use Symfony\Component\Security\Core\Authentication\Token\AbstractToken;

/**
 * Class CASToken.
 */
class CASToken extends AbstractToken
{
    /**
     * @param mixed $user
     */
    public function __construct($user, array $roles = [])
    {
        parent::__construct(roles: $roles);

        $this->setUser(user: $user);

        if ($roles) {
            $this->setAuthenticated(authenticated: true);
        }
    }

    public function getCredentials()
    {
        return null;
    }
}
