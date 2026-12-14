<?php

namespace Capco\Tests\UserBundle\Security;

use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\Tests\OAuthLogoutWebTestCase;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class OpenIDLogoutHandlerTest extends OAuthLogoutWebTestCase
{
    /** @dataProvider destinations */
    public function testOpenIdLogoutUsesTheConfiguredDestinationAndClearsLocalAuthentication(?string $configured, bool $switch, string $expected): void
    {
        $configuration = $this->em->getRepository(Oauth2SSOConfiguration::class)->findOneBy(criteria: []) ?? new Oauth2SSOConfiguration();
        $configuration->setEnabled(enabled: true)->setDisconnectSsoOnLogout(disconnectSsoOnLogout: true)->setPostLogoutRedirectUri($configured)->setClientId('local-client');
        $this->em->persist($configuration);
        $this->em->flush();
        $this->providerSession(provider: 'openid');
        $this->browser->request(method: 'GET', uri: '/logout', parameters: $switch ? ['ssoSwitchUser' => true] : []);
        $parameters = $this->logoutParameters();
        self::assertSame($expected, $parameters['post_logout_redirect_uri']);
        self::assertSame('local-client', $parameters['client_id']);
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{?string, bool, string}> */
    public static function destinations(): iterable
    {
        yield 'configured destination' => ['https://capco.test/projects', false, 'https://capco.test/projects'];

        yield 'homepage fallback' => [null, false, 'https://capco.test/'];

        yield 'switch account callback' => ['https://capco.test/projects', true, 'https://capco.test/login/openid?_destination=https://capco.test/'];
    }
}
