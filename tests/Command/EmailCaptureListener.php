<?php

namespace Capco\Tests\Command;

use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class EmailCaptureListener
{
    /** @var list<Email> */
    public array $messages = [];

    public function onMessage(MessageEvent $event): void
    {
        $message = $event->getMessage();
        if (!$message instanceof Email) {
            throw new \RuntimeException(message: 'Expected an email message.');
        }

        $this->messages[] = clone $message;
    }

    public function getMessageForRecipient(string $recipient): Email
    {
        foreach ($this->messages as $message) {
            $transform = static fn (Address $address): string => $address->getAddress();

            $recipients = [];

            foreach ($message->getTo() as $key => $address) {
                $recipients[$key] = $transform(address: $address);
            }
            if (\in_array(needle: $recipient, haystack: $recipients, strict: true)) {
                return $message;
            }
        }

        throw new \RuntimeException(message: sprintf('No email was captured for %s.', $recipient));
    }

    public function getMessageWithSubject(string $subject): Email
    {
        foreach ($this->messages as $message) {
            if (str_contains(haystack: (string) $message->getSubject(), needle: $subject)) {
                return $message;
            }
        }

        throw new \RuntimeException(message: sprintf('No email was captured with subject %s.', $subject));
    }
}
