<?php

declare(strict_types=1);

namespace Capco\Tests\Authentication;

use Capco\Tests\OAuthWebTestCase;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\SessionWithJsonHandler;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Restores legacy Redis sessions and real OAuth remember-me cookies through HTTP, with transactional SQL cleanup and provider transport doubles.
 */
final class EmailLessSsoSessionTest extends OAuthWebTestCase
{
    /** @dataProvider providers */
    public function testAnExistingSessionWithoutEmailStillAuthenticatesTheSameAccount(string $provider): void
    {
        $user = $this->emailLessAccount(provider: $provider);
        $id = $user->getId();
        $username = $user->getUsername();
        $this->emailLessAccount(provider: $provider);
        $fixture = file_get_contents(filename: __DIR__ . '/../UserBundle/Entity/fixtures/fos-user-token.serialized');
        self::assertIsString($fixture);
        // Adapt the frozen FOS O: token without serializing the migrated User.
        // Its old display name deliberately differs from SQL to prove that the account is refreshed.
        $serializedToken = strtr(string: $fixture, from: [
            serialize(value: 'legacy-account') => serialize(value: $id),
            serialize(value: 'legacy-hash') => serialize(value: $user->getPassword()),
            serialize(value: 'legacy-salt') => serialize(value: $user->getSalt()),
            serialize(value: 'Legacy@example.com') => serialize(value: null),
            serialize(value: 'legacy@example.com') => serialize(value: null),
            serialize(value: ['ROLE_USER', 'ROLE_ADMIN']) => serialize(value: $user->getRoles()),
        ]);
        $session = self::getContainer()->get(id: 'session');
        $session->start();
        $sessionId = $session->getId();

        try {
            $session->set('_security_main', $serializedToken);
            $session->save();
            $session->setId('');
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: $session->getName(), value: $sessionId, expires: null, path: '/', domain: 'capco.test', secure: true));
            $this->em->clear();

            $viewer = $this->graphql(query: '{ viewer { id username email } }')['viewer'];

            self::assertSame(base64_encode(string: 'User:' . $id), $viewer['id']);
            self::assertSame($username, $viewer['username']);
            self::assertNull($viewer['email']);
            $this->selectCookies(cookies: []);
            $this->assertViewer(authenticated: false);
        } finally {
            if ($session->isStarted()) {
                $session->save();
            }
            self::getContainer()->get(id: SessionWithJsonHandler::class)->destroy($sessionId);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function providers(): iterable
    {
        yield 'Facebook without an email claim' => ['facebook'];

        yield 'OpenID without an email claim' => ['openid'];
    }

    /** @dataProvider rememberMeAccounts */
    public function testRememberMeRestoresOnlyEnabledEmailLessSsoAccounts(string $provider, bool $enabled): void
    {
        $this->emailLessAccount(provider: $provider);
        $this->configureProvider(provider: $provider, email: $this->uniqueEmail());
        $claimsPath = 'facebook' === $provider ? '/v8.0/me' : '/openid/userinfo';
        unset($this->providerResponses[$claimsPath]['email']);
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce']);

        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: [
            'code' => 'authorization-code',
            'state' => $parameters['state'],
            '_destination' => '/projects',
            '_remember_me' => '1',
        ]));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $field = 'facebook' === $provider ? 'facebook_id' : 'openId';
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: [$field => $this->providerSubject]);
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getEmail());
        $id = $user->getId();
        $this->assertViewer(authenticated: true, userId: $id);
        $originalSessionId = $this->browser->getRequest()->getSession()->getId();
        $rememberMe = $this->browser->getCookieJar()->get(name: 'REMEMBERME', path: '/', domain: 'capco.test');
        self::assertNotNull($rememberMe, 'The OAuth callback must issue a real remember-me cookie.');

        // Drop all browser credentials without logging out, which would cancel remember-me.
        $this->selectCookies(cookies: []);
        $this->assertViewer(authenticated: false);
        $account = $this->reload(id: $id);
        $account->setEnabled(enabled: $enabled);
        $this->em->flush();
        $this->selectCookies(cookies: [$rememberMe]);
        self::assertNull($this->browser->getCookieJar()->get(name: 'PHPSESSID', path: '/', domain: 'capco.test'));
        $this->em->clear();

        $this->assertViewer(authenticated: $enabled, userId: $id);

        if ($enabled) {
            self::assertNotSame($originalSessionId, $this->browser->getRequest()->getSession()->getId());
        }
        self::assertNull($this->reload(id: $id)->getEmail());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function rememberMeAccounts(): iterable
    {
        foreach (self::providers() as $name => [$provider]) {
            yield $name . ' enabled' => [$provider, true];

            yield $name . ' disabled after login' => [$provider, false];
        }
    }

    private function emailLessAccount(string $provider): User
    {
        $user = $this->account();
        $user->setEmail(email: null);
        $subject = 'existing-' . bin2hex(string: random_bytes(length: 8));
        if ('facebook' === $provider) {
            $user->setFacebookId(facebook_id: $subject);
        } else {
            $user->setOpenId(openId: $subject);
        }
        $this->em->flush();

        return $user;
    }

    /** @param list<Cookie> $cookies */
    private function selectCookies(array $cookies): void
    {
        // A shared kernel needs its session ID reset before reading another browser's cookies.
        $session = $this->browser->getRequest()->getSession();
        if ($session->isStarted()) {
            $session->save();
        }
        $session->setId(id: '');
        $this->browser->getCookieJar()->clear();
        foreach ($cookies as $cookie) {
            $this->browser->getCookieJar()->set(cookie: $cookie);
        }
    }
}
