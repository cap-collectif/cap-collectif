<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Message\AnonymizationReminderMessage;
use Capco\AppBundle\MessageHandler\AnonymizationReminderMessageHandler;
use Capco\AppBundle\Service\MailChimpClient;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Console\Command\Command;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the worker resumes after a failure without resending completed user reminders.
 */
final class SendUserAnonymizationRemindersTest extends DatabaseCommandTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [Manager::user_anonymization_automated => true];
    }

    public function testRetrySkipsUsersWhoseMailchimpResponseWasAlreadyRecorded(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $users = [];
        foreach (['first', 'second', 'third'] as $name) {
            $user = (new User())->setUsername(username: 'reminder-' . $name)->setEmail(email: $name . '@example.test')->setEnabled(enabled: true)->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'));
            $user->clearLastLogin();
            $user->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'token-' . $name);
            $this->entityManager->persist($user);
            $users[] = $user;
        }
        $this->entityManager->flush();

        $recipients = [];
        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnCallback(static function (string $sender, string $recipient) use (&$recipients): bool {
            $recipients[] = $recipient;
            if (2 === \count(value: $recipients)) {
                throw new \RuntimeException(message: 'Simulated network failure');
            }

            return true;
        });
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);
        $handler = self::getContainer()->get(id: AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $transform = static fn ($user): string => $user->getId();

        $mappedUsers = [];

        foreach ($users as $user2) {
            $mappedUsers[] = $transform(user: $user2);
        }

        $message = new AnonymizationReminderMessage(userIds: $mappedUsers, participantIds: []);

        try {
            $handler(message: $message);
            self::fail('The simulated failure should fail the batch after processing the other users.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Anonymization reminders processing failed.', $exception->getMessage());
            self::assertCount(3, $recipients);
        }

        $failed = $recipients[1];
        $completed = $recipients[0];
        self::assertNotNull($connection->fetchOne(query: 'SELECT anonymization_reminder_email_sent_at FROM fos_user WHERE email = ?', params: [$completed]));
        self::assertNotNull($connection->fetchOne(query: 'SELECT anonymization_eligibility_at FROM fos_user WHERE email = ?', params: [$completed]));
        $handler(message: $message);
        self::assertCount(4, $recipients);
        self::assertSame(1, \count(value: array_filter(array: $recipients, callback: static fn (string $email): bool => $email === $completed)));
        self::assertSame($failed, $recipients[3]);
    }

    public function testQueuedUserReminderIsCheckedWithoutResendingBeforeStartingTheDelay(): void
    {
        $user = (new User())
            ->setUsername(username: 'queued-user')
            ->setEmail(email: 'queued-user@example.test')
            ->setEnabled(enabled: true)
            ->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'))
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();

        $mail = $this->createMock(MailChimpClient::class);
        $mail->expects(self::once())->method('sendSingleMessage')->willReturn('queued-user-message');
        $mail->expects(self::exactly(2))->method('wasMessageSent')
            ->with('queued-user-message')->willReturnOnConsecutiveCalls(null, true)
        ;
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);
        $handler = self::getContainer()->get(id: AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $message = new AnonymizationReminderMessage(userIds: [$id], participantIds: []);
        $connection = $this->entityManager->getConnection();
        $query = 'SELECT anonymization_reminder_message_id, anonymization_reminder_email_sent_at, anonymization_eligibility_at FROM fos_user WHERE id = ?';

        $handler(message: $message);
        $connection->update(table: 'fos_user', data: ['confirmation_token' => 'email-change-pending'], criteria: ['id' => $id]);
        $users = $this->entityManager->getRepository(User::class)->findInactiveUsersEmailAndAnonToken(
            new \DateTimeImmutable(datetime: '-365 days'),
            1,
            ids: [$id],
            idsOnly: true
        );
        self::assertSame([['id' => $id]], $users);
        $handler(message: $message);
        $pending = $connection->executeQuery(sql: $query, params: [$id])->fetchAssociative();
        self::assertSame('queued-user-message', $pending['anonymization_reminder_message_id']);
        self::assertNull($pending['anonymization_reminder_email_sent_at']);
        self::assertNull($pending['anonymization_eligibility_at']);

        $command = $this->createCommandTester(commandName: 'capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $command->execute(input: [
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]));
        self::assertStringContainsString('Users to anonymize: 0', $command->getDisplay());

        $handler(message: $message);
        $stored = $connection->fetchAssociative(query: $query, params: [$id]);
        self::assertNull($stored['anonymization_reminder_message_id']);
        self::assertNotNull($stored['anonymization_reminder_email_sent_at']);
        self::assertNotNull($stored['anonymization_eligibility_at']);
    }

    public function testLoginClearsAnAlreadyRecordedQueuedReminder(): void
    {
        $user = (new User())
            ->setUsername(username: 'queued-login')
            ->setEmail(email: 'queued-login@example.test')
            ->setEnabled(enabled: true)
            ->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'))
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();
        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'fos_user', data: ['anonymization_reminder_message_id' => 'queued-login-message'], criteria: ['id' => $id]);
        $this->entityManager->refresh($user);
        $user->setLastLogin(lastLogin: new \DateTime());
        $this->entityManager->flush();

        self::assertNull($connection->fetchOne(query: 'SELECT anonymization_reminder_message_id FROM fos_user WHERE id = ?', params: [$id]));
    }

    /** @dataProvider recoveryMethods */
    public function testRejectedUserCanReceiveAnotherReminderAfterRecovery(string $recovery): void
    {
        $user = (new User())
            ->setUsername(username: 'recovery-' . $recovery)
            ->setEmail(email: 'recovery@example.test')
            ->setEnabled(enabled: true)
            ->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'))
            ->setLastLogin(lastLogin: new \DateTime(datetime: '1904-05-17'))
        ;
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();

        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnOnConsecutiveCalls(MailChimpClient::REJECTED, true);
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);
        $handler = self::getContainer()->get(id: AnonymizationReminderMessageHandler::class);
        $message = new AnonymizationReminderMessage(userIds: [$id], participantIds: []);
        $handler($message);

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: $id);
        self::assertNull($user->getAnonymizationReminderEmailToken());
        if ('login' === $recovery) {
            $user->setLastLogin(lastLogin: new \DateTime());
        } else {
            $user->setEmail(email: 'corrected@example.test');
        }
        self::assertNotNull($user->getAnonymizationReminderEmailToken());
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
        $this->entityManager->flush();

        if ('login' === $recovery) {
            // Simulate the following inactivity period without waiting for it to elapse.
            $this->entityManager->getConnection()->executeStatement(
                sql: 'UPDATE fos_user SET last_login = ? WHERE id = ?',
                params: ['1904-05-18 00:00:00', $id]
            );
        }
        $handler($message);
        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: $id);
        self::assertNotNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNotNull($user->getAnonymizationEligibilityAt());
        if ('login' === $recovery) {
            $user->setLastLogin(lastLogin: new \DateTime());
        } else {
            $user->setEmail(email: 'changed-again@example.test');
        }
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
        $this->entityManager->flush();
        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: $id);
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
    }

    /** @return iterable<string, array{string}> */
    public static function recoveryMethods(): iterable
    {
        yield 'new login' => ['login'];

        yield 'new email address' => ['email'];
    }

    public function testUnchangedLoginAndEmailDoNotRestoreRejectedToken(): void
    {
        $login = new \DateTime(datetime: '2020-01-01');
        $user = (new User())->setEmail(email: 'unchanged@example.test')->setLastLogin(lastLogin: $login);
        $user->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: null);
        $user->setEmail(email: 'unchanged@example.test');
        $user->setLastLogin(lastLogin: clone $login);
        self::assertNull($user->getAnonymizationReminderEmailToken());
    }

    public function testRecentUserWithoutLoginIsNotSelectedOrSentAReminder(): void
    {
        $user = (new User())
            ->setUsername(username: 'recent-without-login')
            ->setEmail(email: 'recent@example.test')
            ->setEnabled(enabled: true)
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $repository = $this->entityManager->getRepository(User::class);
        $limit = new \DateTimeImmutable(datetime: '-365 days');
        self::assertSame([], $repository->findInactiveUsersEmailAndAnonToken($limit, 1, ids: [$user->getId()]));

        $sent = false;
        self::assertTrue($repository->processAnonymizationReminder(
            $user->getId(),
            $user->getEmail(),
            null,
            $limit,
            null,
            30,
            static function () use (&$sent): bool {
                $sent = true;

                return true;
            }
        ));
        self::assertFalse($sent);
    }

    public function testRejectedUserHasNoEligibilityDeadlineAndCanBeAnonymizedDirectly(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $user = (new User())
            ->setUsername(username: 'rejected-reminder')
            ->setEmail(email: 'rejected@example.test')
            ->setEnabled(enabled: true)
            ->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'))
            ->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'rejected-token')
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();

        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturn(MailChimpClient::REJECTED);
        self::getContainer()->set(id: MailChimpClient::class, service: $mail);
        $handler = self::getContainer()->get(id: AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $handler(message: new AnonymizationReminderMessage(userIds: [$id], participantIds: []));

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: $id);
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizationReminderEmailToken());
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());

        $anonymization = $this->createCommandTester(commandName: 'capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $anonymization->execute(input: [
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]), $anonymization->getDisplay());
        self::assertStringContainsString('Users to anonymize: 1', $anonymization->getDisplay());
    }
}
