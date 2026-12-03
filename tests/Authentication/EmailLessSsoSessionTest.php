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
        $user = $this->emailLessAccount($provider);
        $id = $user->getId();
        $username = $user->getUsername();
        $this->emailLessAccount($provider);
        $fixture = file_get_contents(__DIR__ . '/../UserBundle/Entity/fixtures/fos-user-token.serialized');
        self::assertIsString($fixture);
        // Adapt the frozen FOS O: token without serializing the migrated User.
        // Its old display name deliberately differs from SQL to prove that the account is refreshed.
        $serializedToken = strtr($fixture, [
            serialize('legacy-account') => serialize($id),
            serialize('legacy-hash') => serialize($user->getPassword()),
            serialize('legacy-salt') => serialize($user->getSalt()),
            serialize('Legacy@example.com') => serialize(null),
            serialize('legacy@example.com') => serialize(null),
            serialize(['ROLE_USER', 'ROLE_ADMIN']) => serialize($user->getRoles()),
        ]);
        $session = self::getContainer()->get('session');
        $session->start();
        $sessionId = $session->getId();

        try {
            $session->set('_security_main', $serializedToken);
            $session->save();
            $session->setId('');
            $this->browser->getCookieJar()->set(new Cookie($session->getName(), $sessionId, null, '/', 'capco.test', true));
            $this->em->clear();

            $viewer = $this->graphql('{ viewer { id username email } }')['viewer'];

            self::assertSame(base64_encode('User:' . $id), $viewer['id']);
            self::assertSame($username, $viewer['username']);
            self::assertNull($viewer['email']);
            $this->selectCookies([]);
            $this->assertViewer(false);
        } finally {
            if ($session->isStarted()) {
                $session->save();
            }
            self::getContainer()->get(SessionWithJsonHandler::class)->destroy($sessionId);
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
        $this->emailLessAccount($provider);
        $this->configureProvider($provider, $this->uniqueEmail());
        $claimsPath = 'facebook' === $provider ? '/v8.0/me' : '/openid/userinfo';
        unset($this->providerResponses[$claimsPath]['email']);
        $parameters = $this->beginLogin($provider);
        $this->setProviderNonce($parameters['nonce']);

        $this->browser->request('GET', '/login/check-' . $provider . '?' . http_build_query([
            'code' => 'authorization-code',
            'state' => $parameters['state'],
            '_destination' => '/projects',
            '_remember_me' => '1',
        ]));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $field = 'facebook' === $provider ? 'facebook_id' : 'openId';
        $user = $this->em->getRepository(User::class)->findOneBy([$field => $this->providerSubject]);
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getEmail());
        $id = $user->getId();
        $this->assertViewer(true, $id);
        $originalSessionId = $this->browser->getRequest()->getSession()->getId();
        $rememberMe = $this->browser->getCookieJar()->get('REMEMBERME', '/', 'capco.test');
        self::assertNotNull($rememberMe, 'The OAuth callback must issue a real remember-me cookie.');

        // Drop all browser credentials without logging out, which would cancel remember-me.
        $this->selectCookies([]);
        $this->assertViewer(false);
        $account = $this->reload($id);
        $account->setEnabled($enabled);
        $this->em->flush();
        $this->selectCookies([$rememberMe]);
        self::assertNull($this->browser->getCookieJar()->get('PHPSESSID', '/', 'capco.test'));
        $this->em->clear();

        $this->assertViewer($enabled, $id);

        if ($enabled) {
            self::assertNotSame($originalSessionId, $this->browser->getRequest()->getSession()->getId());
        }
        self::assertNull($this->reload($id)->getEmail());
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
        $user->setEmail(null);
        $subject = 'existing-' . bin2hex(random_bytes(8));
        if ('facebook' === $provider) {
            $user->setFacebookId($subject);
        } else {
            $user->setOpenId($subject);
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
        $session->setId('');
        $this->browser->getCookieJar()->clear();
        foreach ($cookies as $cookie) {
            $this->browser->getCookieJar()->set($cookie);
        }
    }
}
