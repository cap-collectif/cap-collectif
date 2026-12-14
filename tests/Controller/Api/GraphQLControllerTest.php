<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use GuzzleHttp\Client;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks actual HTTP statuses, response data and CORS headers with isolated feature flags.
 */
class GraphQLControllerTest extends KernelTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    public static function featureFlagOverrides(): array
    {
        return [Manager::public_api => true];
    }

    /**
     * @dataProvider graphQlEndpoints
     */
    public function testPreflightResponseHasTheExpectedCorsHeaders(string $path, string $origin): void
    {
        $response = $this->createClient()->request(method: Request::METHOD_OPTIONS, uri: $path, options: [
            'headers' => ['Origin' => $origin],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($origin, $response->getHeader('Access-Control-Allow-Origin')[0]);
        self::assertSame('OPTIONS, POST', $response->getHeader('Access-Control-Allow-Methods')[0]);
        self::assertSame("default-src 'none'", $response->getHeader('Content-Security-Policy')[0]);
    }

    /**
     * @dataProvider graphQlEndpoints
     */
    public function testPostRequestReturnsAnEmptyNodeList(string $path, string $origin): void
    {
        $response = $this->createClient()->request(
            method: Request::METHOD_POST,
            uri: $path,
            options: [
                'headers' => ['Origin' => $origin],
                'json' => ['query' => '{ nodes(ids: []) { id } }'],
            ]
        );

        self::assertSame(200, $response->getStatusCode());
        $content = json_decode(json: (string) $response->getBody(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);

        self::assertSame([], $content['data']['nodes']);
    }

    public static function graphQlEndpoints(): \Generator
    {
        yield 'public API' => ['/graphql', '*'];

        yield 'internal API' => ['/graphql/internal', 'https://capco.dev'];
    }

    public function testPostRequestWithInvalidGraphQLSyntaxReturnsBadRequest(): void
    {
        $response = $this->createClient()->request(method: Request::METHOD_POST, uri: '/graphql/internal', options: [
            'http_errors' => false,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Origin' => 'https://capco.dev',
            ],
            'json' => ['query' => "'{ registrationScript }"],
        ]);

        self::assertSame(400, $response->getStatusCode());
    }

    private function createClient(): Client
    {
        return new Client(config: [
            'base_uri' => 'https://capco.test',
            'verify' => false,
        ]);
    }
}
