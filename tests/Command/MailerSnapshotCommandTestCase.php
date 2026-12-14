<?php

namespace Capco\Tests\Command;

use Capco\Tests\Mailer\EmailCaptureTrait;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

abstract class MailerSnapshotCommandTestCase extends DatabaseCommandTestCase
{
    use EmailCaptureTrait;

    protected const EMAIL_SNAPSHOT_DIRECTORY = __DIR__ . '/../../__snapshots__/emails';

    public static function featureFlagOverrides(): array
    {
        return ['multilangue' => true];
    }

    protected function capturePublishedMessages(): PublishedMessageCapture
    {
        $capture = new PublishedMessageCapture();
        $publisher = $this->createMock(Publisher::class);
        $publisher
            ->method('publish')
            ->willReturnCallback(
                static function (string $messageType, Message $message) use ($capture): void {
                    $capture->messages[] = [
                        'type' => $messageType,
                        'body' => (string) $message->getBody(),
                    ];
                }
            )
        ;
        $container = self::getContainer();
        if (!$container->initialized(id: 'swarrot.publisher')) {
            $container->set(id: 'swarrot.publisher', service: $publisher);
        }
        $container->set(id: Publisher::class, service: $publisher);
        $capture->publisher = $publisher;

        return $capture;
    }

    protected function assertEmailMatchesSnapshot(
        Email $message,
        string $snapshotFilename
    ): void {
        self::assertNotEmpty($message->getTo());
        self::assertNotEmpty($message->getFrom());
        self::assertNotEmpty($message->getSubject());
        self::assertNotEmpty($message->getHtmlBody());
        $snapshot = file_get_contents(filename: static::EMAIL_SNAPSHOT_DIRECTORY . '/' . $snapshotFilename);

        self::assertIsString($snapshot);
        self::assertSame($this->normalizeSnapshotBody(body: $snapshot), $this->getSnapshotBody(message: $message));
    }

    protected function updateEmailSnapshot(
        Email $message,
        string $snapshotFilename
    ): void {
        $written = file_put_contents(
            filename: static::EMAIL_SNAPSHOT_DIRECTORY . '/' . $snapshotFilename,
            data: $this->getSnapshotBody(message: $message)
        );

        self::assertIsInt($written);
    }

    protected function getSnapshotBody(Email $message): string
    {
        $body = preg_replace(
            pattern: '#(?<=actionToken\?token=)[^&"\'<\s]+#',
            replacement: 'SNAPSHOT_TOKEN',
            subject: (string) $message->getHtmlBody()
        );
        $body = preg_replace(
            pattern: '#(?<=/profile/followings/)[^/?&"\'<\s]+#',
            replacement: 'SNAPSHOT_TOKEN',
            subject: (string) $body
        );

        return $this->normalizeSnapshotBody(body: (string) $body);
    }

    protected function assertEmailMetadata(
        Email $message,
        string $recipient,
        string $subject
    ): void {
        $transform = static fn (Address $address): string => $address->getAddress();

        $mappedValues = [];

        foreach ($message->getTo() as $key => $address2) {
            $mappedValues[$key] = $transform(address: $address2);
        }

        self::assertContains($recipient, $mappedValues);
        $transform = static fn (Address $address): string => $address->getAddress();

        $mappedValues2 = [];

        foreach ($message->getFrom() as $key => $address2) {
            $mappedValues2[$key] = $transform(address: $address2);
        }

        self::assertContains('assistance@cap-collectif.com', $mappedValues2);
        self::assertStringContainsString($subject, $message->getSubject());
    }

    private function normalizeSnapshotBody(string $body): string
    {
        return (string) preg_replace(pattern: '/[ \t]+$/m', replacement: '', subject: $body);
    }
}

final class PublishedMessageCapture
{
    public Publisher $publisher;

    /** @var list<array{type: string, body: string}> */
    public array $messages = [];

    /** @return list<array<string, mixed>> */
    public function payloadsForType(string $type): array
    {
        $payloads = [];
        foreach ($this->messages as $message) {
            if ($message['type'] === $type) {
                $payloads[] = json_decode(json: $message['body'], associative: true, flags: \JSON_THROW_ON_ERROR);
            }
        }

        return $payloads;
    }
}
