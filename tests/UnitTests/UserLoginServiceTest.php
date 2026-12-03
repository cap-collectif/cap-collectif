<?php

namespace Capco\Tests\UnitTests;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserChecker;
use Capco\UserBundle\Security\UserLoginService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategy;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks session rotation, authenticated identity and refusal of disabled accounts with real security objects.
 */
final class UserLoginServiceTest extends TestCase
{
    public function testItRotatesTheSessionAndStoresTheAuthenticationTokenWithoutLosingSessionData(): void
    {
        $user = (new User())->setId('account-one')->setEmail('user@example.com')->setRoles(['ROLE_ADMIN']);
        $user->setEnabled(true);
        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $tokenStorage = new TokenStorage();
        $session->set('_security_other', 'other-firewall-session');
        $originalSessionId = $session->getId();

        (new UserLoginService(
            $tokenStorage,
            $requestStack,
            new UserChecker(),
            new SessionAuthenticationStrategy(SessionAuthenticationStrategy::MIGRATE)
        ))->loginUser('main', $user);

        self::assertNotSame($originalSessionId, $session->getId());
        $token = $tokenStorage->getToken();
        self::assertInstanceOf(UsernamePasswordToken::class, $token);
        self::assertSame($user, $token->getUser());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $token->getRoleNames());
        self::assertSame('main', $token->getFirewallName());
        $serializedToken = $session->get('_security_main');
        self::assertIsString($serializedToken);
        $storedToken = unserialize($serializedToken);
        self::assertInstanceOf(UsernamePasswordToken::class, $storedToken);
        self::assertSame('user@example.com', $storedToken->getUserIdentifier());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $storedToken->getRoleNames());
        self::assertSame('main', $storedToken->getFirewallName());
        self::assertSame('other-firewall-session', $session->get('_security_other'));
    }

    public function testItRefusesDisabledAccountsWithoutChangingAuthenticationOrSession(): void
    {
        $user = (new User())->setId('disabled-account')->setEmail('disabled@example.com');
        $user->setEnabled(false);
        $session = new Session(new MockArraySessionStorage());
        $session->set('anonymous-data', 'preserved');
        $originalSessionId = $session->getId();
        $request = new Request();
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);
        $tokenStorage = new TokenStorage();
        $service = new UserLoginService(
            $tokenStorage,
            $requestStack,
            new UserChecker(),
            new SessionAuthenticationStrategy(SessionAuthenticationStrategy::MIGRATE)
        );

        try {
            $service->loginUser('main', $user);
            self::fail('Disabled accounts must not be authenticated.');
        } catch (DisabledException $exception) {
            self::assertSame($user, $exception->getUser());
        }

        self::assertNull($tokenStorage->getToken());
        self::assertSame($originalSessionId, $session->getId());
        self::assertFalse($session->has('_security_main'));
        self::assertSame('preserved', $session->get('anonymous-data'));
    }
}
