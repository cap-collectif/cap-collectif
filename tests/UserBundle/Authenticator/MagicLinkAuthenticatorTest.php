<?php

namespace Capco\Tests\UserBundle\Authenticator;

use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\Tests\IdentityWebTestCase;
use Firebase\JWT\JWT;
use Gaufrette\File;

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
final class MagicLinkAuthenticatorTest extends IdentityWebTestCase
{
    private string $privateKey;

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(options: ['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);
        openssl_pkey_export(key: $key, output: $privateKey);
        $this->privateKey = $privateKey;
        $details = openssl_pkey_get_details(key: $key);
        self::assertNotFalse($details);
        $filesystem = $this->createStub(ConfigFileSystem::class);
        $filesystem->method('get')->willReturnCallback(function (string $path) use ($details): File {
            $file = $this->createStub(File::class);
            $file->method('getContent')->willReturn(str_ends_with(haystack: $path, needle: 'private.pem') ? $this->privateKey : $details['key']);

            return $file;
        });
        self::getContainer()->set(id: ConfigFileSystem::class, service: $filesystem);
    }

    /** @dataProvider tokens */
    public function testSignedLinksAuthenticateOnlyAKnownCurrentIdentityAndCleanTheRedirect(string $kind, string $redirect, ?string $expected): void
    {
        $user = $this->account();
        $id = $user->getId();
        $claims = [
            'email' => \in_array(needle: $kind, haystack: ['unknown', 'tampered'], strict: true) ? $this->uniqueEmail() : $user->getEmail(),
            'username' => $user->getUsername(),
            'createdAt' => (new \DateTimeImmutable(datetime: 'expired' === $kind ? '2000-01-01' : 'now'))->format(format: 'Y-m-d H:i:s'),
            'redirect' => $redirect,
        ];
        $token = JWT::encode(payload: $claims, key: $this->privateKey, alg: 'RS256');
        if ('tampered' === $kind) {
            [$header, , $signature] = explode(separator: '.', string: $token);
            $claims['email'] = $user->getEmail();
            $payload = rtrim(string: strtr(string: base64_encode(string: json_encode(value: $claims, flags: \JSON_THROW_ON_ERROR)), from: '+/', to: '-_'), characters: '=');
            $token = $header . '.' . $payload . '.' . $signature;
        } elseif ('malformed' === $kind) {
            $token = 'malformed-token';
        }
        $this->browser->request(method: 'GET', uri: '/magic-link/' . $token);
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame($expected ?? '/', $this->browser->getResponse()->headers->get(key: 'Location'));
        if (null === $expected) {
            self::assertSame(['invalid-token'], $this->browser->getRequest()->getSession()->getFlashBag()->peek('danger'));
        }
        $this->assertViewer(authenticated: null !== $expected, userId: $id);
        self::assertSame($user->getEmail(), $this->reload(id: $id)->getEmail());
    }

    /** @return iterable<string, array{string, string, ?string}> */
    public static function tokens(): iterable
    {
        yield 'valid link' => ['valid', 'https://capco.test/themes', 'https://capco.test/themes'];

        yield 'local path' => ['valid', '/themes', '/themes'];

        yield 'control character in a previously signed link' => ['valid', "/the\tmes", '/'];

        yield 'encoded backslash in a previously signed link' => ['valid', 'https://capco.test/legal%5cdetails', '/'];

        yield 'same origin with mixed case' => ['valid', 'https://Capco.Test/themes', 'https://Capco.Test/themes'];

        yield 'previously signed international destination' => ['valid', 'https://capco.test/actualités?q=été#détails', 'https://capco.test/actualités?q=été#détails'];

        yield 'external redirect' => ['valid', 'https://attacker.example/login', '/'];

        yield 'protocol-relative redirect' => ['valid', '//attacker.example/login', '/'];

        yield 'expired' => ['expired', 'https://capco.test/themes', null];

        yield 'unknown account' => ['unknown', 'https://capco.test/themes', null];

        yield 'forged email with unchanged signature' => ['tampered', 'https://capco.test/themes', null];

        yield 'malformed token' => ['malformed', 'https://capco.test/themes', null];

        yield 'script in redirect' => ['valid', 'https://capco.test/<script>alert("xss")</script>', 'https://capco.test/'];
    }
}
