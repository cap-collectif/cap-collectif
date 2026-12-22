<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\Anonymizer\UserAnonymizer;
use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\AppBundle\Service\EmailRateLimiter;
use Capco\UserBundle\Entity\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Gaufrette\File;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises account contracts through HTTP with fresh database reads, transactional cleanup and external boundary doubles.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class MagicLinkTest extends AccountWebTestCase
{
    private const SEND = 'mutation($input: SendMagicLinkEmailInput!) { sendMagicLinkEmail(input: $input) { errorCode } }';
    private string $privateKey;
    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(options: ['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);
        self::assertTrue(openssl_pkey_export(key: $key, output: $privateKey));
        $this->privateKey = $privateKey;
        $details = openssl_pkey_get_details(key: $key);
        self::assertNotFalse($details);
        $this->publicKey = $details['key'];
        $filesystem = $this->createStub(ConfigFileSystem::class);
        $filesystem->method('get')->willReturnCallback(function (string $path) use ($details): File {
            $file = $this->createStub(File::class);
            $file->method('getContent')->willReturn(str_ends_with(haystack: $path, needle: 'private.pem') ? $this->privateKey : $details['key']);

            return $file;
        });
        self::getContainer()->set(id: ConfigFileSystem::class, service: $filesystem);
    }

    public function testCharacterizationGapRequestedMagicLinkAuthenticatesAndRemainsReplayable(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $result = $this->send(email: $user->getEmail());
        self::assertNull($result['errorCode']);
        self::assertCount(1, $this->messages);
        $url = $this->messages[0]['body']['magicLinkUrl'];
        self::assertNotNull($this->reload(id: $id)->getMagicLinkSentAt());
        $this->request(method: 'GET', uri: $url);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertSame('https://capco.test/themes', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, accountId: $id);
        $this->logout();
        $this->request(method: 'GET', uri: $url);
        $this->assertViewer(authenticated: true, accountId: $id);
    }

    public function testRepeatedMagicLinkRequestReturnsRateLimitErrorWithoutOutboundEffects(): void
    {
        // Exercise the real limiter outside its deliberate test-environment bypass.
        $pool = new ArrayAdapter();
        $cache = $this->createStub(RedisCache::class);
        $cache->method('getItem')->willReturnCallback($pool->getItem(...));
        $cache->method('save')->willReturnCallback($pool->save(...));
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('prod');
        self::getContainer()->set(id: EmailRateLimiter::class, service: new EmailRateLimiter(redis: $cache, logger: new NullLogger(), kernel: $kernel));
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        self::assertNull($this->send(email: $email)['errorCode']);
        self::assertCount(1, $this->messages);
        $sentAt = $this->reload(id: $id)->getMagicLinkSentAt();
        self::assertNotNull($sentAt);
        self::assertSame('EMAIL_RECENTLY_SENT', $this->send(email: $email)['errorCode']);
        self::assertCount(1, $this->messages);
        self::assertEquals($sentAt, $this->reload(id: $id)->getMagicLinkSentAt());
        $this->assertViewer(authenticated: false);
    }

    public function testUnknownEmailReturnsSuccessWithoutPublishingOrCreatingAnAccount(): void
    {
        $email = $this->uniqueEmail();
        self::assertNull($this->send(email: $email)['errorCode']);
        self::assertSame([], $this->messages);
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]));
    }

    /** @dataProvider redirectDestinations */
    public function testRedirectInSentMagicLink(string $redirectUrl, string $expected): void
    {
        $user = $this->account();
        self::assertNull($this->send(email: $user->getEmail(), redirectUrl: $redirectUrl)['errorCode']);
        self::assertCount(1, $this->messages);
        $magicLink = (string) $this->messages[0]['body']['magicLinkUrl'];
        $query = parse_url(url: $magicLink, component: \PHP_URL_QUERY);
        self::assertIsString($query);
        parse_str(string: $query, result: $parameters);
        self::assertSame($expected, $parameters['redirectUrl']);

        $path = parse_url(url: $magicLink, component: \PHP_URL_PATH);
        self::assertIsString($path);
        $token = substr(string: $path, offset: strrpos(haystack: $path, needle: '/') + 1);
        $payload = JWT::decode(jwt: $token, keyOrKeyArray: new Key(keyMaterial: $this->publicKey, algorithm: 'RS256'));

        self::assertSame($expected, $payload->redirect);
    }

    /** @return iterable<string, array{string, string}> */
    public static function redirectDestinations(): iterable
    {
        yield 'external destination' => ['https://attacker.example/login', 'https://capco.test/'];

        yield 'control character' => ["/the\tmes", 'https://capco.test/'];

        yield 'same origin with encoded backslash' => ['https://capco.test/legal%5Cdetails', 'https://capco.test/'];

        yield 'local destination' => ['/themes?lang=fr#Details', '/themes?lang=fr#Details'];

        yield 'same origin with mixed case' => ['https://Capco.Test/themes', 'https://Capco.Test/themes'];

        yield 'international destination' => ['https://capco.test/actualités?q=été&lang=fr#détails', 'https://capco.test/actualités?q=été&lang=fr#détails'];
    }

    public function testAnonymizedAccountCannotUseAnExistingMagicLink(): void
    {
        $user = $this->account();
        $token = $this->token(email: $user->getEmail());
        self::getContainer()->get(id: UserAnonymizer::class)->anonymize($user);
        $this->request(method: 'GET', uri: '/magic-link/' . $token);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->assertViewer(authenticated: false);
    }

    /** @dataProvider invalidTokens */
    public function testRejectsInvalidMagicLinkWithoutAuthenticating(string $kind): void
    {
        $user = $this->account();
        $id = $user->getId();
        $hash = $user->getPassword();
        $email = 'unknown' === $kind ? $this->uniqueEmail() : $user->getEmail();
        $token = $this->token(email: $email, date: 'expired' === $kind ? '2000-01-01 00:00:00' : 'now');
        if ('signature' === $kind) {
            $parts = explode(separator: '.', string: $token);
            $parts[2] = str_repeat(string: 'a', times: \strlen(string: $parts[2]));
            $token = implode(separator: '.', array: $parts);
        }
        $this->request(method: 'GET', uri: '/magic-link/' . $token);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->assertViewer(authenticated: false);
        $user = $this->reload(id: $id);
        self::assertSame($hash, $user->getPassword());
        self::assertNull($user->getMagicLinkSentAt());
        self::assertSame([], $this->messages);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidTokens(): iterable
    {
        yield 'expired' => ['expired'];

        yield 'invalid signature' => ['signature'];

        yield 'unknown account' => ['unknown'];
    }

    /** @dataProvider accountStates */
    public function testCharacterizationGapMagicLinkBypassesAccountStatusChecks(string $state): void
    {
        $user = $this->account();
        $id = $user->getId();
        if ('disabled' === $state) {
            $user->setEnabled(enabled: false);
        } elseif ('locked' === $state) {
            $user->setLocked(value: true);
        } elseif ('unconfirmed' === $state) {
            $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        } elseif ('deleted' === $state) {
            $user->setDeletedAccountAt(date: new \DateTime());
        }
        $this->em->flush();
        $this->request(method: 'GET', uri: '/magic-link/' . $this->token(email: $user->getEmail()));
        self::assertSame('https://capco.test/themes', $this->browser->getResponse()->headers->get(key: 'Location'));
        // Session refresh rejects deleted identities on the next request.
        $this->assertViewer(authenticated: 'deleted' !== $state, accountId: $id);
    }

    /** @return iterable<string, array{string}> */
    public static function accountStates(): iterable
    {
        yield 'disabled' => ['disabled'];

        yield 'locked' => ['locked'];

        yield 'unconfirmed' => ['unconfirmed'];

        yield 'deleted marker' => ['deleted'];
    }

    /** @return array<string, mixed> */
    private function send(string $email, string $redirectUrl = 'https://capco.test/themes'): array
    {
        return $this->graphql(query: self::SEND, variables: ['input' => ['email' => $email, 'redirectUrl' => $redirectUrl]])['sendMagicLinkEmail'];
    }

    private function token(string $email, string $date = 'now'): string
    {
        return JWT::encode(payload: [
            'email' => $email, 'username' => 'Account',
            'createdAt' => (new \DateTimeImmutable(datetime: $date))->format(format: 'Y-m-d H:i:s'),
            'redirect' => 'https://capco.test/themes',
        ], key: $this->privateKey, alg: 'RS256');
    }
}
