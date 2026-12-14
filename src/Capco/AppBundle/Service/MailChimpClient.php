<?php

namespace Capco\AppBundle\Service;

use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use MailchimpTransactional\ApiClient;

class MailChimpClient
{
    public const REJECTED = 'rejected';

    public function __construct(
        private readonly string $mandrillApiKey
    ) {}

    /** @return bool|string True if sent, a message ID if queued, REJECTED for a terminal refusal, false if the send failed. */
    public function sendSingleMessage(
        string $senderEmail,
        string $email,
        string $subject,
        string $htmlContent,
    ): bool|string {
        $messageOptions = [
            'from_email' => $senderEmail,
            'to' => [
                [
                    'email' => $email,
                    'type' => 'to',
                ],
            ],
            'subject' => $subject,
            'html' => $htmlContent,
        ];

        $response = $this->createClient()->messages->send(['message' => $messageOptions]);
        if ($response instanceof RequestException) {
            $status = $response->getResponse()?->getStatusCode();
            if (null === $status || 429 === $status || $status >= 500) {
                throw $response;
            }
        }
        $message = \is_array(value: $response) ? ($response[0] ?? null) : null;
        $id = $message->_id ?? null;

        return match ($message->status ?? null) {
            'sent' => true,
            'queued', 'scheduled' => \is_string(value: $id) && '' !== $id ? $id : false,
            'invalid' => self::REJECTED,
            'rejected', 'bounced' => 'hard-bounce' === ($message->reject_reason ?? null) ? self::REJECTED : false,
            default => false,
        };
    }

    /** Returns null while Mailchimp has no definitive outcome for the message. */
    public function wasMessageSent(string $id): bool|string|null
    {
        try {
            $message = $this->createClient()->messages->info(['id' => $id]);
        } catch (TransferException) {
            return null;
        }

        return match ($message->state ?? null) {
            'sent', 'spam', 'unsub' => true,
            'bounced', 'rejected' => 'hard-bounce' === ($message->reject_reason ?? null) ? self::REJECTED : false,
            'soft-bounced' => false,
            default => null,
        };
    }

    protected function createClient(): ApiClient
    {
        $client = (new ApiClient())->setApiKey(apiKey: $this->mandrillApiKey);
        $client->setTimeout(10);

        return $client;
    }
}
