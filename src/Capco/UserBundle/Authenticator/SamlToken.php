<?php

namespace Capco\UserBundle\Authenticator;

use Symfony\Component\Security\Core\Authentication\Token\AbstractToken;

class SamlToken extends AbstractToken
{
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
