<?php

declare(strict_types=1);

namespace Capco\Tests\Authentication;

use Capco\AppBundle\GraphQL\Mutation\GroupMutation;
use Capco\Tests\OAuthWebTestCase;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\FranceConnect\FranceConnectOptionsModifier;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\Security;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises real OAuth resource owners and account persistence through HTTP with a fixed provider transport.
 */
final class OAuthCallbackTest extends OAuthWebTestCase
{
    /** @dataProvider providers */
    public function testDisabledAccountsCannotLogInThroughOAuth(string $provider, bool $v2 = false): void
    {
        $account = $this->account();
        $id = $account->getId();
        $setter = 'set' . ucfirst(string: $provider) . ('openid' === $provider ? '' : 'Id');
        $account->{$setter}($this->providerSubject);
        $account->setEnabled(enabled: false);
        $this->em->flush();
        $this->configureProvider(provider: $provider, email: $account->getEmail(), v2: $v2);
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce'] ?? 'unused');

        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: [
            'code' => 'authorization-code', 'state' => $parameters['state'] ?? '', '_destination' => '/projects',
        ]));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $error = $this->browser->getRequest()->getSession()->get(name: Security::AUTHENTICATION_ERROR);
        self::assertInstanceOf(DisabledException::class, $error);
        $this->assertViewer(authenticated: false);
        self::assertFalse($this->reload(id: $id)->isEnabled());
    }

    /** @dataProvider providers */
    public function testCallbackCreatesAnAccountWithProviderIdentityAndAnAuthenticatedSession(string $provider, bool $v2 = false): void
    {
        $email = $this->uniqueEmail();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        $this->configureProvider(provider: $provider, email: $email, v2: $v2);
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce'] ?? 'unused');

        $beforeLogin = time();
        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: ['code' => 'authorization-code', 'state' => $parameters['state'] ?? '', '_destination' => '/projects']));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());
        self::assertSame('https://capco.test/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->em->clear();
        $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertInstanceOf(User::class, $account);
        $lastLogin = $account->getLastLogin();
        self::assertNotNull($lastLogin);
        self::assertGreaterThanOrEqual($beforeLogin, $lastLogin->getTimestamp());
        $id = $account->getId();
        self::assertTrue($account->isEnabled());
        self::assertSame('Provider Person', $account->getUsername());
        $getter = 'get' . ucfirst(string: $provider) . ('openid' === $provider ? '' : 'Id');
        self::assertSame($this->providerSubject, $account->{$getter}());
        $tokenGetter = 'get' . ucfirst(string: $provider) . 'AccessToken';
        self::assertSame('provider-access-token', $account->{$tokenGetter}());
        $groups = [];
        foreach ($account->getUserGroups() as $membership) {
            $groups[] = $membership->getGroup()->getTitle();
        }
        sort(array: $groups);
        self::assertSame(['SSO', 'SSO ' . $provider], $groups);
        if ('franceconnect' === $provider) {
            self::assertSame('Provider', $account->getFirstName());
            self::assertSame('Person', $account->getLastName());
            self::assertSame($this->providerResponses[$v2 ? '/api/v2/token' : '/franceconnect/token']['id_token'], $account->getFranceConnectIdToken());
        }
        $this->assertViewer(authenticated: true, userId: $id);
        $neighbor = $this->reload(id: $neighborId);
        self::assertSame($neighborEmail, $neighbor->getEmail());
        self::assertNull($neighbor->{$getter}());
        self::assertCount(0, $neighbor->getUserGroups());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function providers(): iterable
    {
        yield 'OpenID' => ['openid', false];

        yield 'Facebook' => ['facebook', false];

        yield 'FranceConnect v1' => ['franceconnect', false];

        yield 'FranceConnect v2' => ['franceconnect', true];
    }

    /** @dataProvider existingAccounts */
    public function testCallbackReusesTheLocalAccountWithoutChangingItsPasswordOrDuplicatingMemberships(string $provider, bool $linked, bool $v2 = false, bool $differentCasing = false): void
    {
        $providerEmail = $this->uniqueEmail();
        $account = $this->account(email: $linked ? $this->uniqueEmail() : $providerEmail)->setUsername(username: 'Local profile');
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $setter = 'set' . ucfirst(string: $provider) . ('openid' === $provider ? '' : 'Id');
        $getter = 'get' . ucfirst(string: $provider) . ('openid' === $provider ? '' : 'Id');
        if ($linked) {
            $account->{$setter}($this->providerSubject);
        }
        $neighbor = $this->account(email: $linked ? $providerEmail : null);
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        $this->em->flush();
        $this->configureProvider(provider: $provider, email: $differentCasing ? strtoupper(string: $providerEmail) : $providerEmail, v2: $v2);
        // Existing SSO memberships must survive a new provider callback without duplicates.
        $groups = self::getContainer()->get(id: GroupMutation::class);
        $groups->createAndAddUserInGroup($account, 'SSO');
        $groups->createAndAddUserInGroup($account, 'SSO ' . $provider);
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce'] ?? 'unused');

        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: ['code' => 'authorization-code', 'state' => $parameters['state'] ?? '', '_destination' => '/projects']));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        $sessionId = $this->sessionCookieValue();
        for ($request = 0; $request < 2; ++$request) {
            $this->assertViewer(authenticated: true, userId: $id);
            self::assertSame($sessionId, $this->sessionCookieValue());
        }
        $account = $this->reload(id: $id);
        self::assertSame($email, $account->getEmail());
        self::assertSame('Local profile', $account->getUsername());
        self::assertSame($password, $account->getPassword());
        self::assertSame($this->providerSubject, $account->{$getter}());
        $tokenGetter = 'get' . ucfirst(string: $provider) . 'AccessToken';
        self::assertSame('provider-access-token', $account->{$tokenGetter}());
        self::assertSame(['SSO', 'SSO ' . $provider], $this->groupTitles(account: $account));
        self::assertCount(1, $this->em->getRepository(User::class)->findBy(criteria: [match ($provider) {
            'openid' => 'openId', 'facebook' => 'facebook_id', 'franceconnect' => 'franceConnectId', default => throw new \InvalidArgumentException(message: 'Unknown provider')
        } => $this->providerSubject]));
        $neighbor = $this->reload(id: $neighborId);
        self::assertSame($neighborEmail, $neighbor->getEmail());
        self::assertNull($neighbor->{$getter}());
        self::assertCount(0, $neighbor->getUserGroups());

        $this->assertProviderLogout(provider: $provider, v2: $v2);
    }

    /** @return iterable<string, array{string, bool, bool, bool}> */
    public static function existingAccounts(): iterable
    {
        foreach (['openid', 'facebook', 'franceconnect'] as $provider) {
            yield $provider . ' email collision' => [$provider, false, false, false];

            yield $provider . ' email collision with different casing' => [$provider, false, false, true];

            yield $provider . ' linked account with a changed local email' => [$provider, true, false, false];
        }

        yield 'FranceConnect v2 email collision' => ['franceconnect', false, true, false];

        yield 'FranceConnect v2 email collision with different casing' => ['franceconnect', false, true, true];

        yield 'FranceConnect v2 linked account with changed email' => ['franceconnect', true, true, false];
    }

    /** @dataProvider callbackFailures */
    public function testFailedCallbackLeavesTheLocalAccountUnlinkedAndTheSessionAnonymous(string $provider, string $failure, string $message, bool $v2 = false): void
    {
        $account = $this->account()->setUsername(username: 'Unlinked local profile');
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $this->em->flush();
        $this->configureProvider(provider: $provider, email: $email, v2: $v2);
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce'] ?? 'unused');
        $callback = ['code' => 'authorization-code', 'state' => $parameters['state'] ?? ''];
        $tokenPath = $v2 ? '/api/v2/token' : ('facebook' === $provider ? '/v8.0/oauth/access_token' : '/' . $provider . '/token');
        $infoPath = $v2 ? '/api/v2/userinfo' : ('facebook' === $provider ? '/v8.0/me' : '/' . $provider . '/userinfo');
        if ('denied' === $failure) {
            $callback['error'] = 'access_denied';
            unset($callback['code']);
        } elseif ('invalid-token' === $failure) {
            $this->providerResponses[$tokenPath] = ['error' => 'invalid_grant'];
        } elseif ('token-network' === $failure) {
            $this->transportFailurePath = $tokenPath;
        } elseif ('userinfo-network' === $failure) {
            $this->transportFailurePath = $infoPath;
        } elseif ('bad-state' === $failure) {
            $callback['state'] = 'foreign-state';
        } elseif ('bad-nonce' === $failure) {
            $this->setProviderNonce(nonce: 'foreign-nonce');
        } elseif ('expired-state' === $failure) {
            $this->providerCache->deleteItem(key: FranceConnectOptionsModifier::REDIS_FRANCE_CONNECT_TOKENS_CACHE_KEY . '-' . $this->browser->getRequest()->getSession()->getId());
        } elseif ('invalid-signature' === $failure) {
            self::assertIsString($this->providerResponses[$infoPath]);
            $parts = explode(separator: '.', string: $this->providerResponses[$infoPath]);
            $signature = base64_decode(string: strtr(string: $parts[2], from: '-_', to: '+/'));
            $signature[0] = \chr(codepoint: \ord(character: $signature[0]) ^ 1);
            $parts[2] = rtrim(string: strtr(string: base64_encode(string: $signature), from: '+/', to: '-_'), characters: '=');
            $this->providerResponses[$infoPath] = implode(separator: '.', array: $parts);
        } elseif ('malformed-userinfo' === $failure) {
            $this->providerResponses[$infoPath] = 'invalid.jwt.fixture';
        } elseif ('expired-userinfo' === $failure) {
            $this->providerResponses[$infoPath] = $this->signedClaims(claims: ['sub' => $this->providerSubject, 'email' => $email], expiration: self::JWT_NOW - 3600);
        } elseif ('missing-access-token' === $failure) {
            $this->providerResponses[$tokenPath] = ['id_token' => 'provider-id-token'];
        } elseif ('missing-code' === $failure) {
            unset($callback['code']);
        }

        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: $callback));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $error = $this->browser->getRequest()->getSession()->get(name: Security::AUTHENTICATION_ERROR);
        self::assertInstanceOf(AuthenticationException::class, $error);
        // Symfony restores the translator locale after handling the response.
        $expectedMessage = str_starts_with(haystack: $message, needle: 'france-connect-')
            ? self::getContainer()->get(id: 'translator.default')->trans($message, [], null, $this->browser->getRequest()->getLocale())
            : $message;
        self::assertSame($expectedMessage, $error->getMessage());
        $this->assertViewer(authenticated: false);
        $account = $this->reload(id: $id);
        $getter = 'get' . ucfirst(string: $provider) . ('openid' === $provider ? '' : 'Id');
        self::assertNull($account->{$getter}());
        self::assertSame($email, $account->getEmail());
        self::assertSame('Unlinked local profile', $account->getUsername());
        self::assertSame($password, $account->getPassword());
        self::assertCount(0, $account->getUserGroups());
        $transform = static fn (User $user): string => $user->getId();

        $mappedValues = [];

        foreach ($this->em->getRepository(User::class)->findBy(criteria: ['email' => $email]) as $key => $user) {
            $mappedValues[$key] = $transform(user: $user);
        }

        self::assertSame([$id], $mappedValues);
    }

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function callbackFailures(): iterable
    {
        foreach (['openid', 'facebook', 'franceconnect'] as $provider) {
            yield $provider . ' refusal' => [$provider, 'denied', 'franceconnect' === $provider ? 'france-connect-access-denied' : 'No oauth code in the request.', false];

            yield $provider . ' invalid grant' => [$provider, 'invalid-token', 'OAuth error: "invalid_grant"', false];

            yield $provider . ' token endpoint unavailable' => [$provider, 'token-network', 'Error while sending HTTP request', false];

            yield $provider . ' userinfo endpoint unavailable' => [$provider, 'userinfo-network', 'Error while sending HTTP request', false];

            yield $provider . ' missing authorization code' => [$provider, 'missing-code', 'No oauth code in the request.', false];
        }

        yield 'OpenID ID token without access token' => ['openid', 'missing-access-token', 'Not a valid access token.', false];

        yield 'FranceConnect v2 malformed userinfo' => ['franceconnect', 'malformed-userinfo', 'FranceConnect token verification failed.', true];

        yield 'FranceConnect v2 userinfo unavailable' => ['franceconnect', 'userinfo-network', 'Error while retrieving information from FranceConnect.', true];

        yield 'FranceConnect v2 foreign nonce' => ['franceconnect', 'bad-nonce', 'france-connect-connection-error', true];

        yield 'FranceConnect v2 invalid signature' => ['franceconnect', 'invalid-signature', 'FranceConnect signature verification failed.', true];

        yield 'FranceConnect v2 expired userinfo' => ['franceconnect', 'expired-userinfo', 'FranceConnect token expired.', true];

        yield 'FranceConnect foreign state' => ['franceconnect', 'bad-state', 'Given CSRF token is not valid.', false];

        yield 'FranceConnect foreign nonce' => ['franceconnect', 'bad-nonce', 'france-connect-connection-error', false];

        yield 'FranceConnect expired state' => ['franceconnect', 'expired-state', 'france-connect-connection-error', false];
    }

    private function sessionCookieValue(): string
    {
        $cookie = $this->browser->getCookieJar()->get(name: 'PHPSESSID', path: '/', domain: 'capco.test');
        self::assertNotNull($cookie);

        return $cookie->getValue();
    }

    private function assertProviderLogout(string $provider, bool $v2): void
    {
        $this->browser->request(method: 'GET', uri: '/logout', server: ['HTTP_REFERER' => 'https://capco.test/projects']);
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $logoutUrl = (string) $this->browser->getResponse()->headers->get(key: 'Location');
        $expectedLogoutUrl = match ($provider) {
            'openid' => 'https://provider.test/openid/logout',
            'facebook' => 'https://capco.test/projects',
            'franceconnect' => $v2 ? 'https://fcp-low.sbx.dev-franceconnect.fr/api/v2/session/end' : 'https://provider.test/franceconnect/logout',
            default => throw new \InvalidArgumentException(message: 'Unknown provider'),
        };
        self::assertSame($expectedLogoutUrl, strtok(string: $logoutUrl, token: '?'));
        if ('franceconnect' === $provider) {
            parse_str(string: (string) parse_url(url: $logoutUrl, component: \PHP_URL_QUERY), result: $parameters);
            self::assertSame($this->providerResponses[$v2 ? '/api/v2/token' : '/franceconnect/token']['id_token'], $parameters['id_token_hint']);
        }
        $this->assertViewer(authenticated: false);
    }
}
