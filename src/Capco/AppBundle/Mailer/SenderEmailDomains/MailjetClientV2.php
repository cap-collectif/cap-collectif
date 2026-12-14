<?php

namespace Capco\AppBundle\Mailer\SenderEmailDomains;

use Capco\AppBundle\Toggle\Manager as ToggleManager;
use Mailjet\Client;
use Mailjet\Resources;
use Mailjet\Response as MailjetResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MailjetClientV2
{
    public const MAX_RECIPIENTS = 50;

    private readonly Client $client;

    public function __construct(
        public readonly string $mailjetPublicKey,
        public readonly string $mailjetPrivateKey,
        private readonly ToggleManager $toggleManager,
    ) {
        $this->client = new Client(
            key: $mailjetPublicKey,
            secret: $mailjetPrivateKey,
            call: true,
            settings: [
                'version' => 'v3.1',
            ]
        );
    }

    // We ignore missingType.iterableValue because the payload structure depends on the MailJet API
    // @phpstan-ignore missingType.iterableValue
    public function post(array $payload): MailjetResponse
    {
        $payload = [
            'SandboxMode' => $this->toggleManager->isActive(name: ToggleManager::mailjet_sandbox),
            ...$payload, // paylod in second position so that we can override SandboxMode if needed
        ];

        $response = $this->client->post(
            resource: Resources::$Email,
            args: [
                'body' => $payload,
            ]
        );

        if (true !== $response->success() && SymfonyResponse::HTTP_TOO_MANY_REQUESTS === $response->getStatus()) {
            sleep(seconds: 10);
            $response = $this->client->post(
                resource: Resources::$Email,
                args: [
                    'body' => $payload,
                ]
            );
        }

        return $response;
    }
}
