<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Client\OnePasswordClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * @internal
 *
 * @coversNothing
 */
final class OnePasswordClientTest extends TestCase
{
    /**
     * @dataProvider invalidConfigurationProvider
     *
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsInvalidConfigurationWhenCredentialsAreRequested(
        string $connectUrl,
        string $connectToken,
        string $vaultId,
        string $exceptionMessage,
    ): void {
        $client = new OnePasswordClient(httpClient: new MockHttpClient(), connectUrl: $connectUrl, connectToken: $connectToken, vaultId: $vaultId);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($exceptionMessage);

        $client->credentials(itemName: 'instance');
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function invalidConfigurationProvider(): array
    {
        return [
            ['connect.example', 'connect-token', 'vault', '1Password Connect URL must be an absolute HTTP(S) URL.'],
            ['ftp://connect.example', 'connect-token', 'vault', '1Password Connect URL must be an absolute HTTP(S) URL.'],
            ['https://connect.example', ' ', 'vault', '1Password Connect token is required.'],
            ['https://connect.example', 'connect-token', ' ', '1Password vault ID is required.'],
        ];
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsAnEmptyItemName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('1Password item name is required.');

        (new OnePasswordClient(httpClient: new MockHttpClient(), connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: '  ')
        ;
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Asserts the HTTP client buffer implementation option in addition to the public
     * credentials and outgoing request contract.
     */
    public function testItResolvesCredentialsFromTheNamedItem(): void
    {
        $requests = [];
        $httpClient = $this->httpClient(
            responses: [
                new MockResponse(body: '[{"id":"item/id","title":"instance"}]'),
                new MockResponse(body: '{"fields":[{"purpose":"USERNAME","value":"instance"},{"purpose":"PASSWORD","value":"password"}]}'),
            ],
            requests: $requests,
        );

        $client = new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example/', connectToken: 'connect-token', vaultId: 'vault/id');

        self::assertSame(
            ['username' => 'instance', 'password' => 'password'],
            $client->credentials(itemName: ' instance '),
        );
        $mappedRequests = [];

        foreach ($requests as $key => $request) {
            $mappedRequests[$key] = [$request['method'], $request['url']];
        }

        self::assertSame(
            [
                ['GET', 'https://connect.example/v1/vaults/vault%2Fid/items'],
                ['GET', 'https://connect.example/v1/vaults/vault%2Fid/items/item%2Fid'],
            ],
            $mappedRequests,
        );
        self::assertContains('Accept: application/json', $requests[0]['options']['headers']);
        self::assertContains('Authorization: Bearer connect-token', $requests[0]['options']['headers']);
        self::assertFalse($requests[0]['options']['buffer']);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsAnUnknownItem(): void
    {
        $requests = [];
        $httpClient = $this->httpClient(responses: [new MockResponse(body: '[{"id":"other","title":"other"}]')], requests: $requests);

        $this->expectExceptionMessage('1Password item "instance" not found.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsAUsernameThatDoesNotMatchTheItemName(): void
    {
        $requests = [];
        $httpClient = $this->httpClient(
            responses: [
                new MockResponse(body: '[{"id":"item","title":"instance"}]'),
                new MockResponse(body: '{"fields":[{"purpose":"USERNAME","value":"other"},{"purpose":"PASSWORD","value":"password"}]}'),
            ],
            requests: $requests,
        );

        $this->expectExceptionMessage('1Password item "instance" username does not match item name.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItDoesNotExposeTheResponseBodyOnHttpErrors(): void
    {
        $requests = [];
        $httpClient = $this->httpClient(responses: [new MockResponse(body: 'secret response body', info: ['http_code' => 403])], requests: $requests);

        $this->expectExceptionMessage('1Password Connect returned HTTP 403.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItWrapsRequestErrors(): void
    {
        $httpClient = new MockHttpClient(responseFactory: static function (): MockResponse {
            throw new \RuntimeException(message: 'connection refused');
        });

        $this->expectExceptionMessage('1Password Connect request failed.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsInvalidJson(): void
    {
        $httpClient = new MockHttpClient(responseFactory: [
            new MockResponse(body: 'not-json'),
        ]);

        $this->expectExceptionMessage('Invalid JSON returned by 1Password Connect.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsIncompleteLoginFields(): void
    {
        $httpClient = new MockHttpClient(responseFactory: [
            new MockResponse(body: '[{"id":"item","title":"instance"}]'),
            new MockResponse(body: '{"fields":[{"purpose":"USERNAME","value":"instance"}]}'),
        ]);

        $this->expectExceptionMessage('1Password item "instance" has incomplete login fields.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks public credential results and errors with isolated HTTP responses at the
     * external-service boundary.
     */
    public function testItRejectsResponsesLargerThanOneMiB(): void
    {
        $requests = [];
        $httpClient = $this->httpClient(responses: [new MockResponse(body: str_repeat(string: 'a', times: 1048577))], requests: $requests);

        $this->expectExceptionMessage('1Password Connect response is too large.');

        (new OnePasswordClient(httpClient: $httpClient, connectUrl: 'https://connect.example', connectToken: 'connect-token', vaultId: 'vault'))
            ->credentials(itemName: 'instance')
        ;
    }

    /**
     * @param array<int, MockResponse>                                                      $responses
     * @param array<int, array{method: string, url: string, options: array<string, mixed>}> $requests
     */
    private function httpClient(array $responses, array &$requests): MockHttpClient
    {
        $responseIndex = 0;

        return new MockHttpClient(responseFactory: static function (string $method, string $url, array $options) use (&$requests, &$responseIndex, $responses): MockResponse {
            $requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

            return $responses[$responseIndex++];
        });
    }
}
