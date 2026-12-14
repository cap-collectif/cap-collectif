<?php

namespace Capco\Tests\EventListener;

use Capco\AppBundle\EventListener\FranceConnectLogoutSubscriber;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Calls the subscriber directly instead of triggering its effect through HTTP or CLI.
 */
class FranceConnectLogoutSubscriberTest extends TestCase
{
    private FranceConnectLogoutHandler&MockObject $logoutHandler;
    private Manager&MockObject $toggleManager;
    private FranceConnectLogoutSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->logoutHandler = $this->createMock(FranceConnectLogoutHandler::class);
        $this->toggleManager = $this->createMock(Manager::class);

        $this->subscriber = new FranceConnectLogoutSubscriber(
            franceConnectLogoutHandler: $this->logoutHandler,
            toggleManager: $this->toggleManager
        );
    }

    public function testItRedirectsToFranceConnectLogoutWhenImmediateLogoutIsRequired(): void
    {
        $request = Request::create(uri: 'https://capco.dev/profile/edit-profile#account');
        $request->setSession(session: new Session(storage: new MockArraySessionStorage()));
        $request->getSession()->set(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY, value: true);
        $request->getSession()->set(name: FranceConnectLogoutHandler::SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY, value: true);
        $request->getSession()->set(name: FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY, value: 'id-token');
        $request->getSession()->set(
            name: FranceConnectLogoutHandler::SESSION_POST_LOGOUT_REDIRECT_URL_KEY,
            value: 'https://capco.dev/profile/edit-profile#account'
        );

        $kernel = $this->createMock(HttpKernelInterface::class);
        $event = new RequestEvent(kernel: $kernel, request: $request, requestType: HttpKernelInterface::MAIN_REQUEST);

        $this->toggleManager
            ->expects($this->once())
            ->method('isActive')
            ->with('login_franceconnect')
            ->willReturn(true)
        ;
        $this->logoutHandler
            ->expects($this->once())
            ->method('getLogoutUrl')
            ->with(null, 'https://capco.dev/profile/edit-profile#account', $request)
            ->willReturn('https://franceconnect.example/logout')
        ;

        $this->subscriber->onKernelRequest(event: $event);

        $this->assertNotNull($event->getResponse());
        $this->assertSame('https://franceconnect.example/logout', $event->getResponse()->headers->get(key: 'Location'));
        $this->assertFalse($request->getSession()->has(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY));
        $this->assertFalse($request->getSession()->has(name: FranceConnectLogoutHandler::SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY));
        $this->assertFalse($request->getSession()->has(name: FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY));
        $this->assertFalse($request->getSession()->has(name: FranceConnectLogoutHandler::SESSION_POST_LOGOUT_REDIRECT_URL_KEY));
    }
}
