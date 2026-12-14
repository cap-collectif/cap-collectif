<?php

namespace Capco\Tests\EventListener;

use Capco\AppBundle\EventListener\OpenIdCallbackTargetPathSubscriber;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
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
class OpenIdCallbackTargetPathSubscriberTest extends TestCase
{
    private HttpKernelInterface&MockObject $kernel;
    private OpenIdCallbackTargetPathSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->kernel = $this->createMock(HttpKernelInterface::class);
        $this->subscriber = new OpenIdCallbackTargetPathSubscriber(logger: new NullLogger());
    }

    public function testItSavesTargetPathFromProjectReferer(): void
    {
        $request = $this->createCallbackRequest(
            referer: 'https://capco.dev/project/bp7/selection/laureats'
        );
        $event = new RequestEvent(kernel: $this->kernel, request: $request, requestType: HttpKernelInterface::MAIN_REQUEST);

        $this->subscriber->onKernelRequest(event: $event);

        self::assertSame(
            'https://capco.dev/project/bp7/selection/laureats',
            $request->getSession()->get(name: '_security.main.target_path')
        );
    }

    public function testItExtractsDestinationFromOpenIdReferer(): void
    {
        $request = $this->createCallbackRequest(
            referer: 'https://capco.dev/login/openid?_destination='
            . rawurlencode(string: 'https://capco.dev/project/bp7/selection/laureats')
        );
        $event = new RequestEvent(kernel: $this->kernel, request: $request, requestType: HttpKernelInterface::MAIN_REQUEST);

        $this->subscriber->onKernelRequest(event: $event);

        self::assertSame(
            'https://capco.dev/project/bp7/selection/laureats',
            $request->getSession()->get(name: '_security.main.target_path')
        );
    }

    public function testItIgnoresCrossHostReferer(): void
    {
        $request = $this->createCallbackRequest(referer: 'https://budgetparticipatifecologique.smartidf.services/');
        $event = new RequestEvent(kernel: $this->kernel, request: $request, requestType: HttpKernelInterface::MAIN_REQUEST);

        $this->subscriber->onKernelRequest(event: $event);

        self::assertNull($request->getSession()->get(name: '_security.main.target_path'));
    }

    public function testItIgnoresOpenIdProviderRefererOnSameHost(): void
    {
        $request = $this->createCallbackRequest(
            referer: 'https://capco.dev/realms/master/protocol/openid-connect/auth?client_id=platform'
        );
        $event = new RequestEvent(kernel: $this->kernel, request: $request, requestType: HttpKernelInterface::MAIN_REQUEST);

        $this->subscriber->onKernelRequest(event: $event);

        self::assertNull($request->getSession()->get(name: '_security.main.target_path'));
    }

    private function createCallbackRequest(string $referer): Request
    {
        $request = Request::create(
            uri: 'https://capco.dev/login/check-openid?code=abc&session_state=xyz',
            method: Request::METHOD_GET,
            server: ['HTTP_REFERER' => $referer]
        );
        $request->setSession(session: new Session(storage: new MockArraySessionStorage()));

        return $request;
    }
}
