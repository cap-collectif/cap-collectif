<?php

namespace Capco\AppBundle\Service;

use GuzzleHttp\Exception\TransferException;
use MailchimpTransactional\ApiClient;

class MailChimpClient
{
    public function __construct(
        private readonly string $mandrillApiKey
    ) {}

    /** @return bool|string True if sent, a message ID if queued, false if the send failed. */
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
        $message = \is_array($response) ? ($response[0] ?? null) : null;
        $id = $message->_id ?? null;

        return match ($message->status ?? null) {
            'sent' => true,
            'queued', 'scheduled' => \is_string($id) && '' !== $id ? $id : false,
            default => false,
        };
    }

    /** Returns null while Mailchimp has no definitive outcome for the message. */
    public function wasMessageSent(string $id): ?bool
    {
        try {
            $message = $this->createClient()->messages->info(['id' => $id]);
        } catch (TransferException) {
            return null;
        }

        return match ($message->state ?? null) {
            'sent', 'spam', 'unsub' => true,
            'bounced', 'soft-bounced', 'rejected' => false,
            default => null,
        };
    }

    private function createClient(): ApiClient
    {
        $client = (new ApiClient())->setApiKey($this->mandrillApiKey);
        $client->setTimeout(10);

        return $client;
    }
}
