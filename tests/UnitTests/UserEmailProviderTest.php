<?php

namespace Capco\Tests\UnitTests;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Core\User\UserEmailProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public identity lookup outcomes with a repository stub, without claiming database persistence.
 */
final class UserEmailProviderTest extends TestCase
{
    public function testItLoadsAUserByEmail(): void
    {
        $user = (new User())->setEmail(email: 'user@example.com');
        $repository = $this->createStub(UserRepository::class);
        $repository
            ->method('findOneByCanonicalEmail')
            ->willReturnMap([['user@example.com', $user]])
        ;

        self::assertSame($user, (new UserEmailProvider(userRepository: $repository))->loadUserByIdentifier(identifier: 'user@example.com'));
    }

    public function testItRejectsAnUnknownEmail(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $repository->method('findOneByCanonicalEmail')->willReturn(null);

        $this->expectException(UserNotFoundException::class);

        (new UserEmailProvider(userRepository: $repository))->loadUserByIdentifier(identifier: 'unknown@example.com');
    }

    public function testItReloadsAnEmailLessSsoUserByItsSecurityIdentifier(): void
    {
        $user = (new User())->setId(id: 'openid-account')->setOpenId(openId: 'openid-subject');
        $repository = $this->createStub(UserRepository::class);
        $repository->method('find')->willReturnMap([['openid-account', null, null, $user]]);

        self::assertSame($user, (new UserEmailProvider(userRepository: $repository))->loadUserByIdentifier(identifier: 'user:openid-account'));
    }

    public function testItRejectsAnUnknownAccountIdentifierWithoutFallingBackToAnEmail(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $repository->method('find')->willReturn(null);
        $repository->method('findOneByCanonicalEmail')->willReturn(new User());
        $this->expectException(UserNotFoundException::class);

        (new UserEmailProvider(userRepository: $repository))->loadUserByIdentifier(identifier: 'user:deleted-account');
    }

    public function testOptionalLookupReturnsNullForAnUnknownEmail(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $repository->method('findOneByCanonicalEmail')->willReturn(null);

        self::assertNull((new UserEmailProvider(userRepository: $repository))->findUser(email: 'unknown@example.com'));
    }

    public function testRefreshReturnsTheCurrentAccountIdentity(): void
    {
        $sessionUser = (new User())->setId(id: 'account-one')->setEmail(email: 'old@example.com');
        $currentUser = (new User())->setId(id: 'account-one')->setEmail(email: 'new@example.com');
        $repository = $this->createStub(UserRepository::class);
        $repository->method('find')->willReturnMap([['account-one', null, null, $currentUser]]);

        self::assertSame($currentUser, (new UserEmailProvider(userRepository: $repository))->refreshUser(user: $sessionUser));
    }

    public function testRefreshRejectsAnAccountThatNoLongerExists(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $repository->method('find')->willReturn(null);
        $this->expectException(UserNotFoundException::class);

        (new UserEmailProvider(userRepository: $repository))->refreshUser(user: (new User())->setId(id: 'deleted-account'));
    }
}
