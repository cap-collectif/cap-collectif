<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Service\MailChimpClient;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Command\Command;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the Symfony commands and stored outcomes, with a double for external mail.
 */
final class SendParticipantAnonymizationRemindersTest extends DatabaseCommandTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [Manager::user_anonymization_automated => true];
    }

    public function testOnlyAcceptedParticipantMailStartsTheReactionPeriod(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');

        $sent = $this->createParticipant('sent@example.com', '1904-05-17');
        $rejected = $this->createParticipant('rejected@example.com', '1904-05-17');
        $abandoned = $this->createParticipant('abandoned@example.com', null);
        $this->entityManager->flush();
        $sentId = $sent->getId();
        $rejectedId = $rejected->getId();
        $abandonedId = $abandoned->getId();

        $recipients = [];
        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnCallback(
            static function (string $sender, string $recipient) use (&$recipients, $connection, $sentId): bool {
                $recipients[] = $recipient;
                if ('sent@example.com' === $recipient) {
                    $connection->update('participant', [
                        'confirmation_token' => 'pending-change',
                        'new_email_to_confirm' => 'replacement@example.com',
                    ], ['id' => $sentId]);

                    return true;
                }

                return false;
            }
        );
        self::getContainer()->set(MailChimpClient::class, $mail);

        $reminders = $this->createCommandTester('capco:send_anonymize_users_reminder_email_command');
        self::assertSame(Command::FAILURE, $reminders->execute(['--batchSize' => '1']), $reminders->getDisplay());
        self::assertEqualsCanonicalizing(['sent@example.com', 'rejected@example.com'], $recipients);

        $this->entityManager->clear();
        $sent = $this->entityManager->find(Participant::class, $sentId);
        $rejected = $this->entityManager->find(Participant::class, $rejectedId);
        $abandoned = $this->entityManager->find(Participant::class, $abandonedId);
        self::assertInstanceOf(Participant::class, $sent);
        self::assertInstanceOf(Participant::class, $rejected);
        self::assertInstanceOf(Participant::class, $abandoned);
        self::assertNotNull($sent->getAnonymizationReminderEmailSentAt());
        self::assertSame('pending-change', $sent->getConfirmationToken());
        self::assertNull($rejected->getAnonymizationReminderEmailSentAt());
        self::assertNull($abandoned->getAnonymizationReminderEmailSentAt());

        $anonymization = $this->createCommandTester('capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $anonymization->execute([
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 0', $anonymization->getDisplay());
    }

    public function testQueuedReminderIsCheckedWithoutSendingAgainAndProtectsTheParticipant(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $participant = $this->createParticipant('queued@example.com', '1904-05-18');
        $this->entityManager->flush();
        $id = $participant->getId();

        $mail = $this->createMock(MailChimpClient::class);
        $mail->expects(self::once())->method('sendSingleMessage')->willReturn('mandrill-message-id');
        $mail->expects(self::exactly(2))->method('wasMessageSent')
            ->with('mandrill-message-id')->willReturnOnConsecutiveCalls(null, true)
        ;
        self::getContainer()->set(MailChimpClient::class, $mail);

        $reminder = $this->createCommandTester('capco:send_anonymize_users_reminder_email_command');
        $anonymization = $this->createCommandTester('capco:anonymize_users_automated');
        $dateRange = ['--dry-run' => true, '--startAt' => '1904-05-18', '--endAt' => '1904-05-18'];
        $query = 'SELECT anonymization_reminder_email_sent_at, anonymization_reminder_message_id FROM participant WHERE id = ?';

        self::assertSame(Command::SUCCESS, $reminder->execute([]), $reminder->getDisplay());
        $connection->update('participant', ['confirmation_token' => 'pending-change'], ['id' => $id]);
        self::assertSame(Command::SUCCESS, $reminder->execute([]), $reminder->getDisplay());
        self::assertSame([
            'anonymization_reminder_email_sent_at' => null,
            'anonymization_reminder_message_id' => 'mandrill-message-id',
        ], $connection->fetchAssociative($query, [$id]));
        self::assertSame(Command::SUCCESS, $anonymization->execute($dateRange), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 0', $anonymization->getDisplay());

        self::assertSame(Command::SUCCESS, $reminder->execute([]), $reminder->getDisplay());
        $this->entityManager->clear();
        $participant = $this->entityManager->find(Participant::class, $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNotNull($participant->getAnonymizationReminderEmailSentAt());
        self::assertNull($connection->fetchOne('SELECT anonymization_reminder_message_id FROM participant WHERE id = ?', [$id]));
        self::assertSame(Command::SUCCESS, $anonymization->execute($dateRange), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 0', $anonymization->getDisplay());
    }

    private function createParticipant(string $email, ?string $activity): Participant
    {
        $participant = (new Participant())
            ->setToken($email)
            ->setEmail($email)
            ->setLastContributedAt($activity ? new \DateTime($activity) : null)
        ;
        $this->entityManager->persist($participant);

        return $participant;
    }
}
