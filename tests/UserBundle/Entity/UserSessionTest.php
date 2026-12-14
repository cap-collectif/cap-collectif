<?php

namespace Capco\Tests\UserBundle\Entity;

use Capco\AppBundle\Entity\Opinion;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Core\User\UserEmailProvider;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Restores frozen FOS session tokens and checks identity refresh and bounded session data without the removed bundle.
 */
final class UserSessionTest extends TestCase
{
    /** @dataProvider legacyTokens */
    public function testRestoresAnExistingSecurityToken(string $fixture): void
    {
        // Synthetic FOS user data, in both PHP object and legacy Serializable formats.
        $serialized = file_get_contents(filename: __DIR__ . '/fixtures/' . $fixture);
        self::assertIsString($serialized);
        $token = unserialize(data: $serialized);
        self::assertInstanceOf(UsernamePasswordToken::class, $token);
        self::assertSame('main', $token->getFirewallName());
        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $token->getRoleNames());
        $user = $token->getUser();
        self::assertInstanceOf(User::class, $user);
        self::assertSame('legacy-account', $user->getId());
        self::assertSame('Legacy User', $user->getUsername());
        self::assertSame('legacy user', $user->getUsernameCanonical());
        self::assertSame('Legacy@example.com', $user->getEmail());
        self::assertSame('legacy@example.com', $user->getEmailCanonical());
        self::assertSame('legacy-hash', $user->getPassword());
        self::assertSame('legacy-salt', $user->getSalt());
        self::assertTrue($user->isEnabled());

        $currentUser = (new User())->setId(id: 'legacy-account')->setEmail(email: 'Legacy@example.com');
        $currentUser->setPassword(password: 'legacy-hash');
        $currentUser->setSalt(salt: 'legacy-salt');
        $repository = $this->createStub(UserRepository::class);
        $repository->method('find')->willReturnMap([['legacy-account', null, null, $currentUser]]);
        $refreshedUser = (new UserEmailProvider(userRepository: $repository))->refreshUser(user: $user);
        self::assertSame($currentUser, $refreshedUser);
        self::assertTrue($user->isEqualTo(user: $refreshedUser));
    }

    /** @return iterable<string, array{string}> */
    public static function legacyTokens(): iterable
    {
        // Both fixtures use invented identity data; neither was copied from a production session.
        // For the O: fixture, a class named Capco\UserBundle\Entity\User extended the original
        // FOS v3.4.0 user model. PHP's serialize() generated a Symfony UsernamePasswordToken
        // containing that user, using the eight-field layout inherited from FOS.
        yield 'PHP object format' => ['fos-user-token.serialized'];

        // For the C: fixture, the original FOS User::serialize() generated the user payload.
        // Its C:<class-name-length>:"<class-name>":<payload-length>:{<payload>} envelope was
        // constructed manually and substituted for the user inside the same token structure.
        // This reconstructs the legacy Serializable encoding rather than capturing it in production.
        yield 'legacy Serializable format' => ['fos-user-custom-token.serialized'];

        // Keep these bytes frozen: regenerating them with the migrated User would no longer
        // verify that it can read the session formats produced before the migration.
    }

    /** @dataProvider changedLegacyCredentials */
    public function testLegacySessionsAreRejectedWhenCredentialsChange(string $fixture, string $credential): void
    {
        $serialized = file_get_contents(filename: __DIR__ . '/fixtures/' . $fixture);
        self::assertIsString($serialized);
        $token = unserialize(data: $serialized);
        self::assertInstanceOf(UsernamePasswordToken::class, $token);
        $sessionUser = $token->getUser();
        self::assertInstanceOf(User::class, $sessionUser);
        $currentUser = (new User())->setId(id: 'legacy-account')->setEmail(email: 'Legacy@example.com');
        $currentUser->setPassword(password: 'legacy-hash');
        $currentUser->setSalt(salt: 'legacy-salt');

        if ('password' === $credential) {
            $currentUser->setPassword(password: 'new-password-hash');
        } else {
            $currentUser->setSalt(salt: 'new-salt');
        }

        self::assertFalse($sessionUser->isEqualTo(user: $currentUser));
    }

    /** @return iterable<string, array{string, string}> */
    public static function changedLegacyCredentials(): iterable
    {
        foreach (self::legacyTokens() as $format => [$fixture]) {
            yield $format . ' password changed' => [$fixture, 'password'];

            yield $format . ' salt changed' => [$fixture, 'salt'];
        }
    }

    public function testNewSessionsKeepSecurityIdentityWithoutSerializingTheEntityGraph(): void
    {
        $user = (new User())->setId(id: 'account-one')->setEmail(email: 'user@example.com')->setUsername(username: 'User');
        $user->setPassword(password: 'password-hash');
        $user->setEnabled(enabled: true);
        $user->preUpdate();
        $user->setPlainPassword(plainPassword: 'plain-password-secret');
        $user->setBiography(biography: 'private-biography');
        $user->setResetPasswordToken(token: 'reset-token-secret');
        $user->setOpinions(opinions: new ArrayCollection(elements: [(new Opinion())->setTitle(title: 'contribution-content')]));
        $token = new UsernamePasswordToken(user: $user, firewallName: 'main', roles: ['ROLE_USER']);

        $serialized = serialize(value: $token);
        foreach (['plain-password-secret', 'private-biography', 'reset-token-secret', 'contribution-content', 'ArrayCollection'] as $excluded) {
            self::assertStringNotContainsString($excluded, $serialized);
        }
        $restoredToken = unserialize(data: $serialized);
        self::assertInstanceOf(UsernamePasswordToken::class, $restoredToken);
        $restoredUser = $restoredToken->getUser();
        self::assertInstanceOf(User::class, $restoredUser);
        self::assertTrue($user->isEqualTo(user: $restoredUser));
        self::assertSame('user@example.com', $restoredUser->getUserIdentifier());
        self::assertSame('password-hash', $restoredUser->getPassword());
        self::assertTrue($restoredUser->isEnabled());
    }
}
