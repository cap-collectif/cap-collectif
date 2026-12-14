<?php

namespace Capco\Tests\HttpRedirect;

use Capco\AppBundle\Enum\HttpRedirectDuration;
use Capco\AppBundle\Enum\HttpRedirectType;
use Capco\AppBundle\HttpRedirect\HttpRedirectRequestListener;
use Capco\AppBundle\HttpRedirect\HttpRedirectResolver;
use Capco\AppBundle\HttpRedirect\ResolvedHttpRedirection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Calls the request listener directly instead of triggering redirects through HTTP.
 */
class HttpRedirectRequestListenerTest extends TestCase
{
    private HttpRedirectResolver&MockObject $httpRedirectResolver;
    private HttpRedirectRequestListener $listener;

    protected function setUp(): void
    {
        $this->httpRedirectResolver = $this->createMock(HttpRedirectResolver::class);
        $this->listener = new HttpRedirectRequestListener(httpRedirectResolver: $this->httpRedirectResolver);
    }

    public function testItSkipsResolutionForSubRequests(): void
    {
        $event = $this->createRequestEvent(request: Request::create(uri: '/projects'), requestType: HttpKernelInterface::SUB_REQUEST);

        $this->httpRedirectResolver->expects(self::never())->method('resolve');

        $this->listener->onKernelRequest(event: $event);

        self::assertNull($event->getResponse());
    }

    public function testItSetsARedirectResponseWhenARuleMatches(): void
    {
        $request = Request::create(uri: '/projects');
        $event = $this->createRequestEvent(request: $request);

        $this->httpRedirectResolver
            ->expects(self::once())
            ->method('resolve')
            ->with($request)
            ->willReturn(new ResolvedHttpRedirection(
                destinationUrl: 'https://capco.dev/test',
                duration: HttpRedirectDuration::PERMANENT,
                redirectType: HttpRedirectType::REDIRECTION
            ))
        ;

        $this->listener->onKernelRequest(event: $event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(301, $response->getStatusCode());
        self::assertSame('https://capco.dev/test', $response->headers->get(key: 'Location'));
    }

    private function createRequestEvent(Request $request, int $requestType = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        return new RequestEvent(
            kernel: $this->createMock(HttpKernelInterface::class),
            request: $request,
            requestType: $requestType
        );
    }
}
