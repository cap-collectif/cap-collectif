<?php

namespace Capco\Tests\Processor\District;

use Capco\AppBundle\Processor\District\GlobalDistrictNotificationProcessor;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;
use Swarrot\Broker\Message;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status legacy
 *
 * @phpunit-reason Exercises deprecated Swarrot processors directly; migrate the behavior to the HTTP or CLI
 * action and the supported message architecture.
 */
class GlobalDistrictNotificationProcessorTest extends MailerSnapshotCommandTestCase
{
    protected const EMAIL_SNAPSHOT_DIRECTORY = __DIR__ . '/__snapshots__';

    public function testProcessorEmailMatchesSnapshot(): void
    {
        $emails = $this->captureEmails();
        $this->processor()->process(message: $this->message(), options: []);
        $message = $emails->getMessageForRecipient(recipient: 'maxime.auriau@cap-collectif.com');

        $this->assertEmailMetadata(
            message: $message,
            recipient: 'maxime.auriau@cap-collectif.com',
            subject: 'new-project-in-district'
        );

        if ('1' === getenv(name: 'UPDATE_EMAIL_SNAPSHOTS')) {
            $this->updateEmailSnapshot(message: $message, snapshotFilename: 'projectDistrictNotification.html');
        }

        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: 'projectDistrictNotification.html');
    }

    private function processor(): GlobalDistrictNotificationProcessor
    {
        $processor = self::getContainer()->get(id: GlobalDistrictNotificationProcessor::class);
        self::assertInstanceOf(GlobalDistrictNotificationProcessor::class, $processor);

        return $processor;
    }

    private function message(): Message
    {
        return new Message(body: json_encode(value: [
            'projectId' => 'project2',
            'globalDistrict' => 'globalDistrict7',
        ], flags: \JSON_THROW_ON_ERROR));
    }
}
