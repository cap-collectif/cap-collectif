<?php

namespace Capco\Tests\Processor\UserInvite;

use Capco\AppBundle\Processor\UserInvite\UserInviteNewInvitationProcessor;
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
class UserInviteNewInvitationProcessorTest extends MailerSnapshotCommandTestCase
{
    protected const EMAIL_SNAPSHOT_DIRECTORY = __DIR__ . '/__snapshots__';

    public function testProcessorEmailMatchesSnapshot(): void
    {
        $emails = $this->captureEmails();
        $this->processor()->process(message: $this->message(), options: []);
        $message = $emails->getMessageWithSubject(subject: 'email-user-invitation-subject');

        if ('1' === getenv(name: 'UPDATE_EMAIL_SNAPSHOTS')) {
            $this->updateEmailSnapshot(message: $message, snapshotFilename: 'userInvitation.html');
        }

        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: 'userInvitation.html');
    }

    private function processor(): UserInviteNewInvitationProcessor
    {
        $processor = self::getContainer()->get(id: UserInviteNewInvitationProcessor::class);
        self::assertInstanceOf(UserInviteNewInvitationProcessor::class, $processor);

        return $processor;
    }

    private function message(): Message
    {
        return new Message(body: json_encode(value: ['id' => 'remEmailMessage'], flags: \JSON_THROW_ON_ERROR));
    }
}
