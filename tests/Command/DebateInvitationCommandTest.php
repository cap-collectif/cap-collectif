<?php

namespace Capco\Tests\Command;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks command outcomes and captured outbound emails with isolated SQL effects and explicit
 * invitation inputs.
 */
class DebateInvitationCommandTest extends MailerSnapshotCommandTestCase
{
    public function testSendsTestInvitationAndMatchesSnapshot(): void
    {
        $emails = $this->captureEmails();
        $commandTester = $this->createCommandTester(commandName: 'capco:debate:invite');

        $commandTester->execute(input: [
            'debate' => 'debateCannabis',
            '--test-email' => 'maxime.pouessel@cap-collectif.com',
            '--test-token' => true,
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertCount(1, $emails->messages);

        $message = $emails->getMessageForRecipient(recipient: 'maxime.pouessel@cap-collectif.com');
        $this->assertEmailMetadata(
            message: $message,
            recipient: 'maxime.pouessel@cap-collectif.com',
            subject: 'email-debate-launch-subject'
        );
        self::assertStringContainsString('debate-mail-lancement', (string) $message->getHtmlBody());
        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: 'email_debate_test.html');
    }

    public function testSendsLaunchInvitationsAndMatchesSnapshot(): void
    {
        $emails = $this->captureEmails();
        $commandTester = $this->createCommandTester(commandName: 'capco:debate:invite');

        $commandTester->execute(input: [
            'debate' => 'debateCannabis',
            '--test-token' => true,
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertCount(224, $emails->messages);

        $message = $emails->getMessageForRecipient(recipient: 'user@test.com');
        $this->assertEmailMetadata(message: $message, recipient: 'user@test.com', subject: 'email-debate-launch-subject');
        self::assertStringContainsString('debate-mail-lancement', (string) $message->getHtmlBody());
        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: 'email_debate_launch.html');
    }

    public function testSendsDebateRemindersAndMatchesSnapshot(): void
    {
        $emails = $this->captureEmails();
        $commandTester = $this->createCommandTester(commandName: 'capco:debate:invite');

        $commandTester->execute(input: [
            'debate' => 'debateCannabis',
            '--reminder' => true,
            '--test-token' => true,
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertCount(225, $emails->messages);

        $message = $emails->getMessageForRecipient(recipient: 'user@test.com');
        $this->assertEmailMetadata(message: $message, recipient: 'user@test.com', subject: 'email-debate-reminder-subject');
        self::assertStringContainsString('debate-mail-relance', (string) $message->getHtmlBody());
        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: 'email_debate_reminder.html');
    }

    public function testSendsInvitationsInConsecutiveLimitedBatches(): void
    {
        $emails = $this->captureEmails();
        $commandTester = $this->createCommandTester(commandName: 'capco:debate:invite');

        foreach ([100, 200, 224] as $expectedSentEmails) {
            $commandTester->execute(input: [
                'debate' => 'debateCannabis',
                '--test-token' => true,
                '--limit' => 100,
            ]);

            self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
            self::assertCount($expectedSentEmails, $emails->messages);
        }
    }
}
