<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Message\AnonymizationReminderMessage;
use Capco\AppBundle\MessageHandler\AnonymizationReminderMessageHandler;
use Capco\AppBundle\Repository\ParticipantRepository;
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
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');

        $sent = $this->createParticipant(email: 'sent@example.com', activity: '1904-05-17');
        $rejected = $this->createParticipant(email: 'rejected@example.com', activity: '1904-05-17');
        $this->entityManager->flush();
        $sentId = $sent->getId();
        $rejectedId = $rejected->getId();

        $recipients = [];
        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnCallback(
            static function (string $sender, string $recipient) use (&$recipients, $connection, $sentId): bool|string {
                $recipients[] = $recipient;
                if ('sent@example.com' === $recipient) {
                    $connection->update(table: 'participant', data: [
                        'confirmation_token' => 'pending-change',
                        'new_email_to_confirm' => 'replacement@example.com',
                    ], criteria: ['id' => $sentId]);

                    return true;
                }

                return MailChimpClient::REJECTED;
            }
        );
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);

        $this->processReminders();
        self::assertEqualsCanonicalizing(['sent@example.com', 'rejected@example.com'], $recipients);

        $this->entityManager->clear();
        $sent = $this->entityManager->find(className: Participant::class, id: $sentId);
        $rejected = $this->entityManager->find(className: Participant::class, id: $rejectedId);
        self::assertInstanceOf(Participant::class, $sent);
        self::assertInstanceOf(Participant::class, $rejected);
        self::assertNotNull($sent->getAnonymizationReminderEmailSentAt());
        self::assertNotNull($sent->getAnonymizationEligibilityAt());
        self::assertSame('pending-change', $sent->getConfirmationToken());
        self::assertNull($rejected->getAnonymizationReminderEmailSentAt());
        self::assertNull($rejected->getAnonymizationEligibilityAt());
        self::assertSame('', $connection->fetchOne(query: 'SELECT anonymization_reminder_message_id FROM participant WHERE id = ?', params: [$rejectedId]));

        $anonymization = $this->createCommandTester(commandName: 'capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $anonymization->execute(input: [
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 1', $anonymization->getDisplay());
    }

    public function testQueuedReminderIsCheckedWithoutSendingAgainAndProtectsTheParticipant(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $participant = $this->createParticipant(email: 'queued@example.com', activity: '1904-05-18');
        $this->entityManager->flush();
        $id = $participant->getId();

        $mail = $this->createMock(MailChimpClient::class);
        $mail->expects(self::once())->method('sendSingleMessage')->willReturn('mandrill-message-id');
        $mail->expects(self::exactly(2))->method('wasMessageSent')
            ->with('mandrill-message-id')->willReturnOnConsecutiveCalls(null, true)
        ;
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);

        $anonymization = $this->createCommandTester(commandName: 'capco:anonymize_users_automated');
        $dateRange = ['--dry-run' => true, '--startAt' => '1904-05-18', '--endAt' => '1904-05-18'];
        $query = 'SELECT anonymization_reminder_email_sent_at, anonymization_eligibility_at, anonymization_reminder_message_id FROM participant WHERE id = ?';

        $this->processReminders();
        $connection->update(table: 'participant', data: ['confirmation_token' => 'pending-change'], criteria: ['id' => $id]);
        $this->processReminders();
        self::assertSame([
            'anonymization_reminder_email_sent_at' => null,
            'anonymization_eligibility_at' => null,
            'anonymization_reminder_message_id' => 'mandrill-message-id',
        ], $connection->fetchAssociative(query: $query, params: [$id]));
        self::assertSame(Command::SUCCESS, $anonymization->execute(input: $dateRange), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 0', $anonymization->getDisplay());

        $this->processReminders();
        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNotNull($participant->getAnonymizationReminderEmailSentAt());
        self::assertNotNull($participant->getAnonymizationEligibilityAt());
        self::assertNull($connection->fetchOne(query: 'SELECT anonymization_reminder_message_id FROM participant WHERE id = ?', params: [$id]));
        self::assertSame(Command::SUCCESS, $anonymization->execute(input: $dateRange), $anonymization->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 0', $anonymization->getDisplay());
    }

    /** @dataProvider activityChanges */
    public function testActivityOrEmailChangeClearsTheRecordedReminder(string $change): void
    {
        $participant = $this->createParticipant(email: 'participant-reset@example.test', activity: '2020-01-01');
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '2021-01-01'));
        $participant->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '2021-02-01'));
        $this->entityManager->flush();
        $id = $participant->getId();
        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'participant', data: ['anonymization_reminder_message_id' => 'queued-id'], criteria: ['id' => $id]);
        $this->entityManager->refresh($participant);

        if ('contribution' === $change) {
            $participant->recordValidatedParticipation();
        } else {
            $participant->setEmail(email: 'changed@example.test');
        }
        $this->entityManager->flush();

        self::assertSame([
            'anonymization_reminder_email_sent_at' => null,
            'anonymization_eligibility_at' => null,
            'anonymization_reminder_message_id' => null,
        ], $connection->fetchAssociative(
            query: 'SELECT anonymization_reminder_email_sent_at, anonymization_eligibility_at, anonymization_reminder_message_id FROM participant WHERE id = ?',
            params: [$id]
        ));
    }

    /** @return iterable<string, array{string}> */
    public static function activityChanges(): iterable
    {
        yield 'validated contribution' => ['contribution'];

        yield 'email change' => ['email'];
    }

    private function createParticipant(string $email, ?string $activity): Participant
    {
        $participant = (new Participant())
            ->setToken(token: $email)
            ->setEmail(email: $email)
            ->setLastContributedAt(lastContributedAt: $activity ? new \DateTime(datetime: $activity) : null)
        ;
        $this->entityManager->persist($participant);

        return $participant;
    }

    private function processReminders(int $batchSize = 1000): void
    {
        $handler = self::getContainer()->get(id: AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $participants = self::getContainer()->get(id: ParticipantRepository::class)->findInactiveParticipantsEmailAndAnonToken(new \DateTimeImmutable(datetime: '-1 day'), $batchSize);
        $handler(message: new AnonymizationReminderMessage(userIds: [], participantIds: array_column(array: $participants, column_key: 'id')));
    }
}
