<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Repository\RegistrationFormRepository;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\SessionWithJsonHandler;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AccountWebTestCase extends WebTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    protected const PASSWORD = 'Account123!';
    protected KernelBrowser $browser;
    protected EntityManagerInterface $em;

    /** @var MailerService&MockObject */
    protected MailerService $mailer;

    /** @var list<array{type: string, body: array<string, mixed>}> */
    protected array $messages = [];

    /** @var array<string, true> */
    private array $sessionIds = [];

    /** @var list<string> */
    private array $createdAccountIds = [];
    private ?string $backchannelEnv = null;
    private ?string $backchannelServer = null;

    protected function setUp(): void
    {
        // This secret is only used by the local test kernel; no SSO request is made.
        $this->backchannelEnv = $_ENV['SYMFONY_OPENID_BACKCHANNEL_SECRET'] ?? null;
        $this->backchannelServer = $_SERVER['SYMFONY_OPENID_BACKCHANNEL_SECRET'] ?? null;
        $_ENV['SYMFONY_OPENID_BACKCHANNEL_SECRET'] ??= 'account-contract-tests';
        $_SERVER['SYMFONY_OPENID_BACKCHANNEL_SECRET'] ??= 'account-contract-tests';
        $this->browser = self::createClient(options: [], server: [
            'HTTP_HOST' => 'capco.test',
            'HTTPS' => 'on',
            'HTTP_USER_AGENT' => 'Account characterization tests',
        ]);
        $this->browser->disableReboot();
        $container = self::getContainer();
        self::assertSame('test', self::$kernel->getEnvironment(), 'Account tests require the test environment.');
        $this->em = $container->get(id: 'doctrine')->getManager();
        $this->em->getConnection()->beginTransaction();
        $listener = $container->get(id: ElasticsearchDoctrineListener::class);
        $this->em->getEventManager()->removeEventListener(events: $listener->getSubscribedEvents(), listener: $listener);
        $container->set(id: Indexer::class, service: $this->createIndexer());
        $this->configureMailer();
        $publisher = $this->createStub(Publisher::class);
        $publisher->method('publish')->willReturnCallback(function (string $type, Message $message): void {
            $this->messages[] = ['type' => $type, 'body' => json_decode(json: (string) $message->getBody(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR)];
        });
        $container->set(id: 'swarrot.publisher', service: $publisher);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->em)) {
                $connection = $this->em->getConnection();
                $transactionLevel = $connection->getTransactionNestingLevel();
                while ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }
                $this->em->clear();
                self::assertSame(1, $transactionLevel, 'Every request must remain inside the test transaction.');
            }
        } finally {
            try {
                if ($this->sessionIds) {
                    $session = self::getContainer()->get(id: 'session');
                    if ($session->isStarted()) {
                        $session->save();
                    }
                    $handler = self::getContainer()->get(id: SessionWithJsonHandler::class);
                    foreach (array_keys(array: $this->sessionIds) as $id) {
                        $handler->destroy($id);
                    }
                }
            } finally {
                if ($this->createdAccountIds) {
                    self::getContainer()->get(id: 'snc_redis.default')->srem('recalculate_user_counters', $this->createdAccountIds);
                }
                if (null === $this->backchannelEnv) {
                    unset($_ENV['SYMFONY_OPENID_BACKCHANNEL_SECRET']);
                } else {
                    $_ENV['SYMFONY_OPENID_BACKCHANNEL_SECRET'] = $this->backchannelEnv;
                }
                if (null === $this->backchannelServer) {
                    unset($_SERVER['SYMFONY_OPENID_BACKCHANNEL_SECRET']);
                } else {
                    $_SERVER['SYMFONY_OPENID_BACKCHANNEL_SECRET'] = $this->backchannelServer;
                }
                parent::tearDown();
            }
        }
    }

    public static function featureFlagOverrides(): array
    {
        return ['registration' => true, 'restrict_registration_via_email_domain' => false, 'login_cas' => false, 'login_saml' => false, 'shield_mode' => false];
    }

    protected function configureMailer(): void
    {
        $this->mailer = $this->createMock(MailerService::class);
        self::getContainer()->set(id: MailerService::class, service: $this->mailer);
    }

    protected function createIndexer(): Indexer
    {
        return $this->createStub(Indexer::class);
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    protected function request(string $method, string $uri, array $parameters = [], array $files = [], array $server = [], ?string $content = null): void
    {
        try {
            $this->browser->request(method: $method, uri: $uri, parameters: $parameters, files: $files, server: $server, content: $content);
            self::assertSame(1, $this->em->getConnection()->getTransactionNestingLevel(), 'Every request must remain inside the test transaction.');
        } finally {
            $request = $this->browser->getRequest();
            if ($request && $request->hasSession() && '' !== $request->getSession()->getId()) {
                $this->sessionIds[$request->getSession()->getId()] = true;
            }
        }
    }

    protected function setFeature(string $feature, bool $enabled): void
    {
        $this->setFeatureFlags(overrides: [$feature => $enabled]);
    }

    protected function allowRegistrationWithoutCustomResponses(): void
    {
        $form = self::getContainer()->get(id: RegistrationFormRepository::class)->findCurrent();
        self::assertNotNull($form);
        foreach ($form->getQuestionsArray() as $association) {
            $association->getQuestion()->setRequired(false);
        }
        $this->em->flush();
    }

    protected function uniqueEmail(): string
    {
        return 'account-' . bin2hex(string: random_bytes(length: 8)) . '@gmail.com';
    }

    protected function account(?string $email = null): User
    {
        $user = new User();
        $user->setEmail(email: $email ?? $this->uniqueEmail());
        $user->setUsername(username: 'Account ' . bin2hex(string: random_bytes(length: 8)));
        $user->setPlainPassword(plainPassword: self::PASSWORD);
        $user->setEnabled(enabled: true);
        $user->setConfirmationToken(confirmationToken: null);
        $this->em->persist($user);
        $this->em->flush();
        $this->createdAccountIds[] = $user->getId();

        return $user;
    }

    protected function reload(string $id): User
    {
        $this->em->clear();
        $user = $this->em->find(className: User::class, id: $id);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    protected function graphResponse(string $query, array $variables = []): array
    {
        $this->request(method: 'POST', uri: '/graphql/internal', parameters: [], files: [], server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: json_encode(value: ['query' => $query, 'variables' => $variables], flags: \JSON_THROW_ON_ERROR));
        self::assertSame(200, $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());

        return json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    protected function graphql(string $query, array $variables = []): array
    {
        $response = $this->graphResponse(query: $query, variables: $variables);
        self::assertArrayNotHasKey('errors', $response, json_encode(value: $response, flags: \JSON_THROW_ON_ERROR));

        self::assertArrayHasKey('data', $response, json_encode(value: $response, flags: \JSON_THROW_ON_ERROR));

        return $response['data'];
    }

    protected function login(string $email, string $password = self::PASSWORD, bool $accepted = true, ?int $status = null, ?bool $sessionAccess = null): void
    {
        $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        $this->request(method: 'POST', uri: '/login_check', parameters: [], files: [], server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(value: [
            'username' => $email, 'password' => $password,
        ], flags: \JSON_THROW_ON_ERROR));
        self::assertSame($status ?? ($accepted ? 200 : 401), $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());
        $payload = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        if (200 === $this->browser->getResponse()->getStatusCode()) {
            self::assertSame($accepted, $payload['success']);
        } else {
            self::assertSame('Bad credentials.', $payload['reason']);
        }
        $this->assertViewer(authenticated: $sessionAccess ?? $accepted, accountId: $account ? $account->getId() : null);
    }

    protected function assertViewer(bool $authenticated, ?string $accountId = null): void
    {
        $response = $this->graphResponse(query: '{ viewer { id } }');
        self::assertArrayNotHasKey('errors', $response);
        if ($authenticated) {
            self::assertArrayHasKey('data', $response, json_encode(value: $response, flags: \JSON_THROW_ON_ERROR));
            self::assertNotNull($response['data']['viewer']);
            if (null !== $accountId) {
                self::assertSame(base64_encode(string: 'User:' . $accountId), $response['data']['viewer']['id']);
            }
        } else {
            self::assertArrayNotHasKey('data', $response);
            $warnings = $response['extensions']['warnings'] ?? [];
            self::assertNotEmpty($warnings);
            self::assertSame(['viewer'], $warnings[0]['path']);
        }
    }

    protected function logout(): void
    {
        $this->request(method: 'GET', uri: '/logout');
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->assertViewer(authenticated: false);
    }
}
