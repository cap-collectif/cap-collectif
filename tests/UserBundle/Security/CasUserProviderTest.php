<?php

namespace Capco\Tests\UserBundle\Security;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Handler\CasHandler;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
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
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class CasUserProviderTest extends IdentityWebTestCase
{
    private ?string $casIdentifier = null;

    protected function tearDown(): void
    {
        try {
            if (null !== $this->casIdentifier && isset($this->em)) {
                $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['casId' => $this->casIdentifier]);
                if (null !== $account) {
                    self::getContainer()->get(id: 'snc_redis.default')->srem('recalculate_user_counters', [$account->getId()]);
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    /** @dataProvider accountStates */
    public function testCasLoginCreatesOrReusesItsLocalAccountWithoutOverwritingItsProfile(string $instance, bool $existing): void
    {
        $_ENV['SYMFONY_INSTANCE_NAME'] = $instance;
        $configuration = $this->em->getRepository(CASSSOConfiguration::class)->findOneBy(criteria: []) ?? new CASSSOConfiguration();
        $configuration->setEnabled(enabled: true);
        $this->em->persist($configuration);
        $this->em->flush();
        $this->setFeature(feature: 'login_cas', enabled: true);
        $identifier = 'marie.dupont-' . bin2hex(string: random_bytes(length: 8));
        $this->casIdentifier = $identifier;
        $expectedEmail = $identifier . '@fake-email-cap-collectif.com';
        $existingId = null;
        $existingPassword = null;
        if ($existing) {
            $account = $this->account()->setCasId(casId: $identifier)->setUsername(username: 'Updated CAS profile');
            $expectedEmail = $account->getEmail();
            $existingId = $account->getId();
            $existingPassword = $account->getPassword();
            $this->em->flush();
        }
        $cas = $this->createStub(CasHandler::class);
        self::getContainer()->set(id: CasHandler::class, service: $cas);
        $session = self::getContainer()->get(id: 'session');
        $session->set('cas_login', $identifier);
        $session->save();
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: $session->getName(), value: $session->getId()));
        $viewer = $this->graphql(query: '{ viewer { id username email } }')['viewer'];
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['casId' => $identifier]);
        self::assertNotNull($user);
        $username = $viewer['username'];
        if ($existing) {
            self::assertSame('Updated CAS profile', $username);
        } elseif ('univ-lille' === $instance) {
            self::assertMatchesRegularExpression('/^[A-Z]{2}[0-9a-f]{4}$/D', $username);
        } else {
            self::assertSame($identifier, $username);
        }
        self::assertSame($username, $user->getUsername());
        self::assertSame($expectedEmail, $user->getEmail());
        self::assertTrue($user->isEnabled());
        self::assertCount(1, $user->getUserGroups());
        self::assertSame('CAS', $user->getUserGroups()->first()->getGroup()->getTitle());
        $id = $user->getId();
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $id), $viewer['id']);
        self::assertSame($expectedEmail, $viewer['email']);
        if ($existing) {
            self::assertSame($existingId, $id);
            self::assertSame($existingPassword, $user->getPassword());
        }
        $viewer = $this->graphql(query: '{ viewer { id username } }')['viewer'];
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $id), $viewer['id']);
        self::assertSame($username, $viewer['username']);
        $this->em->clear();
        self::assertCount(1, $this->em->getRepository(User::class)->findBy(criteria: ['casId' => $identifier]));
        $persisted = $this->em->find(className: User::class, id: $id);
        self::assertCount(1, $persisted->getUserGroups());
        self::assertSame($username, $persisted->getUsername());
        self::assertSame($expectedEmail, $persisted->getEmail());
        if ($existing) {
            self::assertSame($existingPassword, $persisted->getPassword());
        }
    }

    /** @return iterable<string, array{string, bool}> */
    public static function accountStates(): iterable
    {
        yield 'new CAS account' => ['dev', false];

        yield 'existing account with updated profile' => ['dev', true];

        yield 'new Univ-Lille account' => ['univ-lille', false];

        yield 'existing Univ-Lille account with updated profile' => ['univ-lille', true];
    }

    /** @dataProvider disabledCasConfigurations */
    public function testCasSessionDoesNotAuthenticateWhenCasIsDisabled(bool $configurationEnabled, bool $featureEnabled): void
    {
        $configuration = $this->em->getRepository(CASSSOConfiguration::class)->findOneBy(criteria: []) ?? new CASSSOConfiguration();
        $configuration->setEnabled(enabled: $configurationEnabled);
        $this->em->persist($configuration);
        $this->setFeature(feature: 'login_cas', enabled: $featureEnabled);
        $identifier = 'cas-disabled-' . bin2hex(string: random_bytes(length: 8));
        $account = $this->account()->setCasId(casId: $identifier);
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $this->em->flush();
        self::getContainer()->set(id: CasHandler::class, service: $this->createStub(CasHandler::class));
        $session = self::getContainer()->get(id: 'session');
        $session->set('cas_login', $identifier);
        $session->save();
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: $session->getName(), value: $session->getId()));

        $this->assertViewer(authenticated: false);

        $account = $this->reload(id: $id);
        self::assertSame($identifier, $account->getCasId());
        self::assertSame($email, $account->getEmail());
        self::assertSame($password, $account->getPassword());
        self::assertCount(0, $account->getUserGroups());
        self::assertCount(1, $this->em->getRepository(User::class)->findBy(criteria: ['casId' => $identifier]));
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function disabledCasConfigurations(): iterable
    {
        yield 'feature disabled' => [true, false];

        yield 'configuration disabled' => [false, true];
    }
}
