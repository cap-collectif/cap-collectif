<?php

declare(strict_types=1);

namespace Capco\Tests\Mutation;

use Capco\AppBundle\GraphQL\Mutation\ResetPasswordMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\PasswordResetService;
use Capco\UserBundle\Security\UserLoginService;
use Overblog\GraphQLBundle\Definition\Argument;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks the mutation's expiry decision with an in-memory account and no HTTP session.
 */
final class ResetPasswordMutationTest extends KernelTestCase
{
    /** @dataProvider inactiveRequests */
    public function testInactiveRequestReturnsInvalidLinkWithoutLoggingIn(?\DateTime $requestedAt): void
    {
        $user = (new User())->setResetPasswordToken(token: 'fixture')->setPasswordRequestedAt(passwordRequestedAt: $requestedAt);
        $users = $this->createStub(UserRepository::class);
        $users->method('findOneBy')->willReturn($user);
        $container = self::getContainer();
        $container->set(id: UserRepository::class, service: $users);
        $service = $container->get(id: PasswordResetService::class);
        self::assertInstanceOf(PasswordResetService::class, $service);

        $login = $this->createMock(UserLoginService::class);
        $login->expects(self::never())->method('loginUser');
        $mutation = new ResetPasswordMutation(
            session: $this->createStub(SessionInterface::class),
            formFactory: $this->createStub(FormFactoryInterface::class),
            passwordReset: $service,
            loginManager: $login,
            translator: $this->createStub(TranslatorInterface::class),
            logger: new NullLogger(),
            firewallName: 'main',
        );

        $result = $mutation(args: new Argument(rawArguments: ['input' => ['token' => 'fixture', 'password' => 'Fixture123!']]));

        self::assertSame('INVALID_OR_EXPIRED_TOKEN', $result['errorCode']);
        self::assertSame('The password reset link is invalid or has expired.', $result['error']);
        self::assertNull($user->getPassword());
        self::assertSame('fixture', $user->getResetPasswordToken());
        self::assertSame($requestedAt, $user->getPasswordRequestedAt());
    }

    /** @return iterable<string, array{?\DateTime}> */
    public static function inactiveRequests(): iterable
    {
        yield 'past the configured lifetime' => [new \DateTime(datetime: '2000-01-01 UTC')];

        yield 'missing request date' => [null];
    }
}
