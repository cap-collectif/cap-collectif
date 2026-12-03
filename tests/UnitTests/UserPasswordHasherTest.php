<?php

namespace Capco\Tests\UnitTests;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserPasswordHasher;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher as SymfonyUserPasswordHasher;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies usable password hashes and credential erasure with real users and the Symfony hasher.
 */
final class UserPasswordHasherTest extends TestCase
{
    public function testItHashesAndErasesAPlainPassword(): void
    {
        $user = (new User())->setPlainPassword('Changed456!');
        $hasher = $this->hasher();

        $hasher->hashPasswordIfNeeded($user);

        self::assertTrue(password_verify('Changed456!', (string) $user->getPassword()));
        self::assertFalse(password_verify('wrong-password', (string) $user->getPassword()));
        self::assertNull($user->getPlainPassword());
        $hash = $user->getPassword();
        $hasher->hashPasswordIfNeeded($user);
        self::assertSame($hash, $user->getPassword());
    }

    /** @dataProvider existingPasswords */
    public function testItPreservesThePasswordWithoutPlainCredentials(?string $password): void
    {
        $user = (new User())->setPassword($password);

        $this->hasher()->hashPasswordIfNeeded($user);

        self::assertSame($password, $user->getPassword());
        self::assertNull($user->getPlainPassword());
    }

    /** @return iterable<string, array{?string}> */
    public static function existingPasswords(): iterable
    {
        yield 'account without a password' => [null];

        yield 'existing hash' => ['$2y$04$existing-password-hash'];
    }

    private function hasher(): UserPasswordHasher
    {
        return new UserPasswordHasher(new SymfonyUserPasswordHasher(new PasswordHasherFactory([
            User::class => ['algorithm' => 'bcrypt', 'cost' => 4],
        ])));
    }
}
