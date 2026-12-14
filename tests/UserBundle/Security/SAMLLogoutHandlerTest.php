<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Security;

use Capco\Tests\SamlWebTestCase;
use SimpleSAML\Auth\Simple;
use SimpleSAML\Configuration;
use SimpleSAML\Session;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Observes local logout over HTTP and the external IdP logout destination using a transient SimpleSAML session.
 */
final class SAMLLogoutHandlerTest extends SamlWebTestCase
{
    /** @dataProvider featureStates */
    public function testLogoutClearsTheLocalSessionAndContactsTheIdpOnlyWhenEnabled(bool $enabled): void
    {
        // The library's cleanup runs normally, with a transient session that never writes provider data.
        Configuration::setPreLoadedConfig(config: Configuration::loadFromArray(config: ['baseurlpath' => 'https://saml-provider.test/', 'secretsalt' => 'test-only-saml-secret', 'session.phpsession.cookiename' => 'SAMLContract']));
        Session::useTransientSession();
        $account = $this->account();
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $client = $this->createMock(Simple::class);
        $client->expects($enabled ? self::once() : self::never())->method('logout')->with('/projects');
        $this->setSamlClient(client: $client);
        $this->setFeature(feature: 'login_saml', enabled: $enabled);
        $this->browser->loginUser(user: $account);
        $session = self::getContainer()->get(id: 'session');
        $session->set('saml-contract-marker', 'private session data');
        $session->save();
        $oldSessionId = $session->getId();
        $this->assertViewer(authenticated: true, userId: $id);

        $this->browser->request(method: 'GET', uri: '/logout', parameters: [], files: [], server: ['HTTP_REFERER' => '/projects']);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        self::assertNull($this->browser->getRequest()->getSession()->get(name: 'saml-contract-marker'));
        $this->assertViewer(authenticated: false);
        // Replaying the pre-logout cookie cannot restore authentication or private session data.
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: $session->getName(), value: $oldSessionId));
        $this->assertViewer(authenticated: false);
        self::assertNull($this->browser->getRequest()->getSession()->get(name: 'saml-contract-marker'));
        $account = $this->reload(id: $id);
        self::assertSame($email, $account->getEmail());
        self::assertSame($password, $account->getPassword());
    }

    /** @return iterable<string, array{bool}> */
    public static function featureStates(): iterable
    {
        yield 'SAML enabled' => [true];

        yield 'SAML disabled' => [false];
    }
}
