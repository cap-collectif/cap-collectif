<?php

namespace Capco\Tests;

use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

abstract class OAuthLogoutWebTestCase extends IdentityWebTestCase
{
    protected function providerSession(string $provider): SessionInterface
    {
        $owner = $this->createStub(ResourceOwnerInterface::class);
        $owner->method('getOption')->willReturn('https://provider.test/logout');
        self::getContainer()->set(id: 'hwi_oauth.resource_owner.' . $provider, service: $owner);
        $user = $this->account();
        $this->login(email: $user->getEmail());
        $user = $this->reload(id: $user->getId());
        $token = new OAuthToken(accessToken: 'access-token', roles: $user->getRoles());
        $token->setUser(user: $user);
        $token->setAuthenticated(authenticated: true);
        $token->setResourceOwnerName(resourceOwnerName: $provider);
        $token->setRawToken(token: ['access_token' => 'access-token', 'id_token' => 'identity-token']);
        $session = $this->browser->getRequest()->getSession();
        $session->set(name: '_security_main', value: serialize(value: $token));
        $session->set(name: 'theToken', value: serialize(value: $token->__serialize()));
        $session->save();

        return $session;
    }

    /** @return array<int|string, array<mixed>|string> */
    protected function logoutParameters(): array
    {
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $url = $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertSame('https://provider.test/logout', strtok(string: $url, token: '?'));
        parse_str(string: (string) parse_url(url: (string) $url, component: \PHP_URL_QUERY), result: $parameters);

        return $parameters;
    }
}
