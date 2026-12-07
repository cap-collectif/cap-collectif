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
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $users = [];
        foreach (['first', 'second', 'third'] as $name) {
            $user = (new User())->setUsername('reminder-' . $name)->setEmail($name . '@example.test')->setEnabled(true)->setCreatedAt(new \DateTime('1904-05-17'));
            $user->clearLastLogin();
            $user->setAnonymizationReminderEmailToken('token-' . $name);
            $this->entityManager->persist($user);
            $users[] = $user;
        }
        $this->entityManager->flush();

        $recipients = [];
        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnCallback(static function (string $sender, string $recipient) use (&$recipients): bool {
            $recipients[] = $recipient;
            if (2 === \count($recipients)) {
                throw new \RuntimeException('Simulated network failure');
            }

            return true;
        });
        self::getContainer()->set(MailChimpClient::class, $mail);
        $handler = self::getContainer()->get(AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $message = new AnonymizationReminderMessage(array_map(static fn ($user): string => $user->getId(), $users), []);

        try {
            $handler($message);
            self::fail('The simulated failure should fail the batch after processing the other users.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Anonymization reminders processing failed.', $exception->getMessage());
            self::assertCount(3, $recipients);
        }

        $failed = $recipients[1];
        $completed = $recipients[0];
        self::assertNotNull($connection->fetchOne('SELECT anonymization_reminder_email_sent_at FROM fos_user WHERE email = ?', [$completed]));
        self::assertNotNull($connection->fetchOne('SELECT anonymization_eligibility_at FROM fos_user WHERE email = ?', [$completed]));
        $handler($message);
        self::assertCount(4, $recipients);
        self::assertSame(1, \count(array_filter($recipients, static fn (string $email): bool => $email === $completed)));
        self::assertSame($failed, $recipients[3]);
    }

    public function testQueuedUserReminderIsCheckedWithoutResendingBeforeStartingTheDelay(): void
    {
        $user = (new User())
            ->setUsername('queued-user')
            ->setEmail('queued-user@example.test')
            ->setEnabled(true)
            ->setCreatedAt(new \DateTime('1904-05-17'))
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
        self::getContainer()->set(MailChimpClient::class, $mail);
        $handler = self::getContainer()->get(AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $message = new AnonymizationReminderMessage([$id], []);
        $connection = $this->entityManager->getConnection();
        $query = 'SELECT anonymization_reminder_message_id, anonymization_reminder_email_sent_at, anonymization_eligibility_at FROM fos_user WHERE id = ?';

        $handler($message);
        $connection->update('fos_user', ['confirmation_token' => 'email-change-pending'], ['id' => $id]);
        $users = $this->entityManager->getRepository(User::class)->findInactiveUsersEmailAndAnonToken(
            new \DateTimeImmutable('-365 days'),
            1,
            ids: [$id],
            idsOnly: true
        );
        self::assertSame([['id' => $id]], $users);
        $handler($message);
        $pending = $connection->executeQuery($query, [$id])->fetchAssociative();
        self::assertSame('queued-user-message', $pending['anonymization_reminder_message_id']);
        self::assertNull($pending['anonymization_reminder_email_sent_at']);
        self::assertNull($pending['anonymization_eligibility_at']);

        $command = $this->createCommandTester('capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $command->execute([
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]));
        self::assertStringContainsString('Users to anonymize: 0', $command->getDisplay());

        $handler($message);
        $stored = $connection->fetchAssociative($query, [$id]);
        self::assertNull($stored['anonymization_reminder_message_id']);
        self::assertNotNull($stored['anonymization_reminder_email_sent_at']);
        self::assertNotNull($stored['anonymization_eligibility_at']);
    }

    public function testLoginClearsAnAlreadyRecordedQueuedReminder(): void
    {
        $user = (new User())
            ->setUsername('queued-login')
            ->setEmail('queued-login@example.test')
            ->setEnabled(true)
            ->setCreatedAt(new \DateTime('1904-05-17'))
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();
        $connection = $this->entityManager->getConnection();
        $connection->update('fos_user', ['anonymization_reminder_message_id' => 'queued-login-message'], ['id' => $id]);
        $this->entityManager->refresh($user);
        $user->setLastLogin(new \DateTime());
        $this->entityManager->flush();

        self::assertNull($connection->fetchOne('SELECT anonymization_reminder_message_id FROM fos_user WHERE id = ?', [$id]));
    }

    /** @dataProvider recoveryMethods */
    public function testRejectedUserCanReceiveAnotherReminderAfterRecovery(string $recovery): void
    {
        $user = (new User())
            ->setUsername('recovery-' . $recovery)
            ->setEmail('recovery@example.test')
            ->setEnabled(true)
            ->setCreatedAt(new \DateTime('1904-05-17'))
            ->setLastLogin(new \DateTime('1904-05-17'))
        ;
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();

        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturnOnConsecutiveCalls(MailChimpClient::REJECTED, true);
        self::getContainer()->set(MailChimpClient::class, $mail);
        $handler = self::getContainer()->get(AnonymizationReminderMessageHandler::class);
        $message = new AnonymizationReminderMessage([$id], []);
        $handler($message);

        $this->entityManager->clear();
        $user = $this->entityManager->find(User::class, $id);
        self::assertNull($user->getAnonymizationReminderEmailToken());
        if ('login' === $recovery) {
            $user->setLastLogin(new \DateTime());
        } else {
            $user->setEmail('corrected@example.test');
        }
        self::assertNotNull($user->getAnonymizationReminderEmailToken());
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
        $this->entityManager->flush();

        if ('login' === $recovery) {
            // Simulate the following inactivity period without waiting for it to elapse.
            $this->entityManager->getConnection()->executeStatement(
                'UPDATE fos_user SET last_login = ? WHERE id = ?',
                ['1904-05-18 00:00:00', $id]
            );
        }
        $handler($message);
        $this->entityManager->clear();
        $user = $this->entityManager->find(User::class, $id);
        self::assertNotNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNotNull($user->getAnonymizationEligibilityAt());
        if ('login' === $recovery) {
            $user->setLastLogin(new \DateTime());
        } else {
            $user->setEmail('changed-again@example.test');
        }
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
        $this->entityManager->flush();
        $this->entityManager->clear();
        $user = $this->entityManager->find(User::class, $id);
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
        $login = new \DateTime('2020-01-01');
        $user = (new User())->setEmail('unchanged@example.test')->setLastLogin($login);
        $user->setAnonymizationReminderEmailToken(null);
        $user->setEmail('unchanged@example.test');
        $user->setLastLogin(clone $login);
        self::assertNull($user->getAnonymizationReminderEmailToken());
    }

    public function testRecentUserWithoutLoginIsNotSelectedOrSentAReminder(): void
    {
        $user = (new User())
            ->setUsername('recent-without-login')
            ->setEmail('recent@example.test')
            ->setEnabled(true)
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $repository = $this->entityManager->getRepository(User::class);
        $limit = new \DateTimeImmutable('-365 days');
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
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $user = (new User())
            ->setUsername('rejected-reminder')
            ->setEmail('rejected@example.test')
            ->setEnabled(true)
            ->setCreatedAt(new \DateTime('1904-05-17'))
            ->setAnonymizationReminderEmailToken('rejected-token')
        ;
        $user->clearLastLogin();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $id = $user->getId();

        $mail = $this->createStub(MailChimpClient::class);
        $mail->method('sendSingleMessage')->willReturn(MailChimpClient::REJECTED);
        self::getContainer()->set(MailChimpClient::class, $mail);
        $handler = self::getContainer()->get(AnonymizationReminderMessageHandler::class);
        self::assertInstanceOf(AnonymizationReminderMessageHandler::class, $handler);
        $handler(new AnonymizationReminderMessage([$id], []));

        $this->entityManager->clear();
        $user = $this->entityManager->find(User::class, $id);
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizationReminderEmailToken());
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());

        $anonymization = $this->createCommandTester('capco:anonymize_users_automated');
        self::assertSame(Command::SUCCESS, $anonymization->execute([
            '--dry-run' => true,
            '--startAt' => '1904-05-17',
            '--endAt' => '1904-05-17',
        ]), $anonymization->getDisplay());
        self::assertStringContainsString('Users to anonymize: 1', $anonymization->getDisplay());
    }
}
