<?php

declare(strict_types=1);

namespace Capco\Tests\PublicApi;

use Capco\AppBundle\Client\OnePasswordClient;
use Capco\AppBundle\PublicApi\InternalGraphQLBasicAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class InternalGraphQLBasicAuthenticatorTest extends TestCase
{
    public function testAuthenticatesCredentialsFromOnePassword(): void
    {
        $authenticator = $this->createAuthenticator();
        $request = Request::create(uri: '/graphql/internal', method: 'POST');
        $request->headers->set(key: 'Authorization', values: 'Basic ' . base64_encode(string: 'dev:secret'));

        $user = $authenticator->getUser(
            credentials: $authenticator->getCredentials(request: $request),
            userProvider: $this->createMock(UserProviderInterface::class)
        );

        self::assertNotNull($user);
        self::assertSame('dev', $user->getUserIdentifier());
        self::assertContains(InternalGraphQLBasicAuthenticator::ROLE, $user->getRoles());
    }

    public function testRejectsInvalidPassword(): void
    {
        $authenticator = $this->createAuthenticator();
        $request = Request::create(uri: '/graphql/internal', method: 'POST');
        $request->headers->set(key: 'Authorization', values: 'Basic ' . base64_encode(string: 'dev:wrong'));

        $user = $authenticator->getUser(
            credentials: $authenticator->getCredentials(request: $request),
            userProvider: $this->createMock(UserProviderInterface::class)
        );

        self::assertNull($user);
    }

    private function createAuthenticator(): InternalGraphQLBasicAuthenticator
    {
        $httpClient = new MockHttpClient(responseFactory: [
            new MockResponse(body: json_encode(value: [
                ['id' => 'item-id', 'title' => 'dev'],
            ], flags: \JSON_THROW_ON_ERROR)),
            new MockResponse(body: json_encode(value: [
                'fields' => [
                    ['purpose' => 'USERNAME', 'value' => 'dev'],
                    ['purpose' => 'PASSWORD', 'value' => 'secret'],
                ],
            ], flags: \JSON_THROW_ON_ERROR)),
            new MockResponse(body: json_encode(value: [
                ['id' => 'item-id', 'title' => 'dev'],
            ], flags: \JSON_THROW_ON_ERROR)),
            new MockResponse(body: json_encode(value: [
                'fields' => [
                    ['purpose' => 'USERNAME', 'value' => 'dev'],
                    ['purpose' => 'PASSWORD', 'value' => 'secret'],
                ],
            ], flags: \JSON_THROW_ON_ERROR)),
        ]);

        return new InternalGraphQLBasicAuthenticator(
            onePasswordClient: new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'),
            instanceName: 'dev'
        );
    }
}
