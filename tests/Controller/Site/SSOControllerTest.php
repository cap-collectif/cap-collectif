<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Checks the private Symfony security session target-path key rather than proving the
 * destination through the HTTP login flow.
 */
final class SSOControllerTest extends WebTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    private KernelBrowser $client;
    private bool $providerWasEnabled;
    private bool $profileConfigurationWasMutated = false;
    private ?string $profileConfigurationClientId = null;
    private ?string $profileConfigurationProfileUrl = null;
    private ?string $profileUserId = null;
    private ?string $profileUserOpenId = null;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        $configuration = $this->getOauth2Configuration();
        $this->providerWasEnabled = $configuration->isEnabled();
        $configuration->setEnabled(enabled: true);
        self::getContainer()->get(id: EntityManagerInterface::class)->flush();

        self::getContainer()
            ->get(id: RedisCache::class)
            ->deleteItem(OpenIDOptionsModifier::getCacheKey(environment: 'test'))
        ;
    }

    protected function tearDown(): void
    {
        if (null !== $this->profileUserId) {
            $user = self::getContainer()->get(id: EntityManagerInterface::class)->getRepository(User::class)->find($this->profileUserId);
            if ($user instanceof User) {
                $user->setOpenId(openId: $this->profileUserOpenId);
                self::getContainer()->get(id: EntityManagerInterface::class)->flush();
            }
        }

        $configuration = $this->getOauth2Configuration();
        if ($this->profileConfigurationWasMutated) {
            $configuration
                ->setClientId(clientId: $this->profileConfigurationClientId ?? '')
                ->setProfileUrl(profileUrl: $this->profileConfigurationProfileUrl)
            ;
        }
        $configuration->setEnabled(enabled: $this->providerWasEnabled);
        self::getContainer()->get(id: EntityManagerInterface::class)->flush();
        self::getContainer()
            ->get(id: RedisCache::class)
            ->deleteItem(OpenIDOptionsModifier::getCacheKey(environment: 'test'))
        ;

        parent::tearDown();
    }

    public static function featureFlagOverrides(): array
    {
        return [Manager::login_openid => true, Manager::profiles => false];
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testOpenidLoginRedirectsToTheConfiguredProviderAndPreservesDestination(): void
    {
        $this->client->request(method: Request::METHOD_GET, uri: '/login/openid?_destination=https://capco.test/');

        $response = $this->client->getResponse();
        self::assertSame(302, $response->getStatusCode());

        $location = $response->headers->get(key: 'Location');
        self::assertNotNull($location);
        self::assertStringStartsWith($this->getOauth2Configuration()->getAuthorizationUrl(), $location);

        $query = [];
        parse_str(string: (string) parse_url(url: $location, component: \PHP_URL_QUERY), result: $query);
        self::assertArrayHasKey('redirect_uri', $query);
        self::assertSame('/login/check-openid', parse_url(url: $query['redirect_uri'], component: \PHP_URL_PATH));
        self::assertSame(
            'https://capco.test/',
            $this->client->getRequest()->getSession()->get(name: '_security.main.target_path')
        );
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testOpenIdProfileRedirectsToKeycloakWithTheClientReferrer(): void
    {
        $this->setFeatureFlags(overrides: [Manager::profiles => false]);

        $configuration = $this->getOauth2Configuration();
        $this->profileConfigurationWasMutated = true;
        $this->profileConfigurationClientId = $configuration->getClientId();
        $this->profileConfigurationProfileUrl = $configuration->getProfileUrl();
        $configuration
            ->setEnabled(enabled: true)
            ->setClientId('capco-local')
            ->setProfileUrl('https://keycloak.capco.test/realms/capco-test/account')
        ;
        self::getContainer()->get(id: EntityManagerInterface::class)->flush();
        $user = self::getContainer()->get(id: EntityManagerInterface::class)->getRepository(User::class)->findOneBy([]);
        self::assertInstanceOf(User::class, $user);
        $this->profileUserId = $user->getId();
        $this->profileUserOpenId = $user->getOpenId();
        $user->setOpenId(openId: 'openid-subject');
        self::getContainer()->get(id: EntityManagerInterface::class)->flush();
        $this->client->loginUser(user: $user);
        $this->client->request(method: Request::METHOD_GET, uri: '/sso/profile?referrer=https://capco.test/');

        $response = $this->client->getResponse();
        self::assertSame(302, $response->getStatusCode());
        $location = $response->headers->get(key: 'Location');
        self::assertNotNull($location);
        self::assertSame('https://keycloak.capco.test/realms/capco-test/account', strtok(string: $location, token: '?'));

        $query = [];
        parse_str(string: (string) parse_url(url: $location, component: \PHP_URL_QUERY), result: $query);
        self::assertSame('capco-local', $query['referrer']);
        self::assertSame('https://capco.test/', $query['referrer_uri']);
    }

    private function getOauth2Configuration(): Oauth2SSOConfiguration
    {
        $configuration = self::getContainer()
            ->get(id: EntityManagerInterface::class)
            ->getRepository(Oauth2SSOConfiguration::class)
            ->find('ssoOauth2')
        ;

        self::assertInstanceOf(Oauth2SSOConfiguration::class, $configuration);

        return $configuration;
    }
}
