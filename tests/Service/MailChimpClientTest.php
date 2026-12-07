<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Service\MailChimpClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use MailchimpTransactional\ApiClient;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies how the installed SDK handles temporary HTTP errors without a real request.
 */
final class MailChimpClientTest extends TestCase
{
    /** @dataProvider temporaryHttpStatuses */
    public function testTemporaryHttpErrorsAreRetried(int $status): void
    {
        $client = $this->clientWithResponse(new Response($status));
        $this->expectException(RequestException::class);
        $client->sendSingleMessage('sender@example.test', 'recipient@example.test', 'subject', 'body');
    }

    /** @return iterable<string, array{int}> */
    public static function temporaryHttpStatuses(): iterable
    {
        yield 'rate limit' => [429];

        yield 'unavailable' => [503];
    }

    /**
     * @dataProvider sendOutcomes
     *
     * @param array<string, string> $message
     */
    public function testSendOutcome(array $message, bool|string $expected): void
    {
        $response = new Response(200, ['Content-Type' => 'application/json'], json_encode([$message], JSON_THROW_ON_ERROR));
        $client = $this->clientWithResponse($response);

        self::assertSame($expected, $client->sendSingleMessage('sender@example.test', 'recipient@example.test', 'subject', 'body'));
    }

    /** @return iterable<string, array{array<string, string>, bool|string}> */
    public static function sendOutcomes(): iterable
    {
        yield 'sent' => [['status' => 'sent'], true];

        yield 'queued' => [['status' => 'queued', '_id' => 'message-id'], 'message-id'];

        yield 'scheduled' => [['status' => 'scheduled', '_id' => 'message-id'], 'message-id'];

        yield 'invalid' => [['status' => 'invalid'], MailChimpClient::REJECTED];

        yield 'hard bounce' => [['status' => 'rejected', 'reject_reason' => 'hard-bounce'], MailChimpClient::REJECTED];

        yield 'unsigned' => [['status' => 'rejected', 'reject_reason' => 'unsigned'], false];

        yield 'soft bounce' => [['status' => 'rejected', 'reject_reason' => 'soft-bounce'], false];

        yield 'unknown reason' => [['status' => 'rejected', 'reject_reason' => 'unknown'], false];

        yield 'missing reason' => [['status' => 'rejected'], false];

        yield 'soft bounced status' => [['status' => 'soft-bounced'], false];
    }

    /**
     * @dataProvider messageOutcomes
     *
     * @param array<string, string> $message
     */
    public function testMessageOutcome(array $message, bool|string|null $expected): void
    {
        $response = new Response(200, ['Content-Type' => 'application/json'], json_encode($message, JSON_THROW_ON_ERROR));
        $client = $this->clientWithResponse($response);

        self::assertSame($expected, $client->wasMessageSent('message-id'));
    }

    /** @return iterable<string, array{array<string, string>, null|bool|string}> */
    public static function messageOutcomes(): iterable
    {
        yield 'sent' => [['state' => 'sent'], true];

        yield 'queued' => [['state' => 'queued'], null];

        yield 'hard bounce' => [['state' => 'bounced', 'reject_reason' => 'hard-bounce'], MailChimpClient::REJECTED];

        yield 'soft bounce' => [['state' => 'soft-bounced'], false];

        yield 'unsigned' => [['state' => 'rejected', 'reject_reason' => 'unsigned'], false];

        yield 'unknown bounce' => [['state' => 'bounced'], false];

        yield 'unknown rejection' => [['state' => 'rejected'], false];
    }

    private function clientWithResponse(Response $response): MailChimpClient
    {
        $http = new Client(['handler' => HandlerStack::create(new MockHandler([$response]))]);
        $api = new class($http) extends ApiClient {
            public function __construct(Client $http)
            {
                parent::__construct();
                $this->requestClient = $http;
            }
        };

        return new class($api) extends MailChimpClient {
            public function __construct(private readonly ApiClient $api)
            {
                parent::__construct('test-key');
            }

            protected function createClient(): ApiClient
            {
                return $this->api;
            }
        };
    }
}
