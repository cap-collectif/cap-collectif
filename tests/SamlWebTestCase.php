<?php

declare(strict_types=1);

namespace Capco\Tests;

use Capco\UserBundle\Authenticator\SamlAuthenticator;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\Core\User\SamlUserProvider;
use Psr\Log\LoggerInterface;
use SimpleSAML\Auth\Simple;

abstract class SamlWebTestCase extends IdentityWebTestCase
{
    protected ?string $samlIdentifier = null;

    /** @var array<string, array{process: false|string, env: ?string, server: ?string}> */
    private array $samlEnvironment = [];

    protected function setUp(): void
    {
        foreach (['SYMFONY_LOGIN_SAML_ALLOWED' => 'true', 'SYMFONY_SAML_SP' => 'dev'] as $key => $value) {
            $this->samlEnvironment[$key] = ['process' => getenv(name: $key), 'env' => $_ENV[$key] ?? null, 'server' => $_SERVER[$key] ?? null];
            putenv(assignment: $key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
        parent::setUp();
    }

    protected function tearDown(): void
    {
        try {
            // Accounts created by SSO are not registered by the account preparation helper.
            if (null !== $this->samlIdentifier) {
                $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['samlId' => $this->samlIdentifier]);
                if (null !== $account) {
                    self::getContainer()->get(id: 'snc_redis.default')->srem('recalculate_user_counters', [$account->getId()]);
                }
            }
        } finally {
            try {
                parent::tearDown();
            } finally {
                foreach ($this->samlEnvironment as $key => $original) {
                    putenv(assignment: false === $original['process'] ? $key : $key . '=' . $original['process']);
                    if (null === $original['env']) {
                        unset($_ENV[$key]);
                    } else {
                        $_ENV[$key] = $original['env'];
                    }
                    if (null === $original['server']) {
                        unset($_SERVER[$key]);
                    } else {
                        $_SERVER[$key] = $original['server'];
                    }
                }
            }
        }
    }

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): SamlTestKernel
    {
        $debug = (bool) ($options['debug'] ?? $_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? true);

        return new SamlTestKernel(environment: 'test', debug: $debug);
    }

    /** @param array<string, list<string>> $attributes */
    protected function configureSaml(array $attributes, string $idp = 'dev'): void
    {
        $client = $this->createStub(Simple::class);
        $client->method('isAuthenticated')->willReturn(true);
        $client->method('getAttributes')->willReturn($attributes);
        $this->setSamlClient(client: $client, idp: $idp);
    }

    protected function setSamlClient(Simple $client, string $idp = 'dev'): void
    {
        $container = self::getContainer();
        $container->set(id: Simple::class, service: $client);
        $logger = $container->get(id: 'logger');
        self::assertInstanceOf(LoggerInterface::class, $logger);
        $provider = $container->get(id: SamlUserProvider::class);
        self::assertInstanceOf(SamlUserProvider::class, $provider);
        // Configure the real authenticator with the scenario's IdP, without changing the shared kernel cache.
        $container->set(id: SamlAuthenticator::class, service: new SamlAuthenticator(samlAuth: $client, samlIdp: $idp, logger: $logger, samlUserProvider: $provider));
        $this->setFeature(feature: 'login_saml', enabled: true);
    }
}
