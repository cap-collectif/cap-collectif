<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Command\SendAnonymizeUsersReminderEmailCommand;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Message\AnonymizationReminderMessage;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Service\MailChimpClient;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemoryTransport;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the cron schedules its work without invoking the external mail provider.
 */
final class SendAnonymizeUsersReminderEmailCommandTest extends DatabaseCommandTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [Manager::user_anonymization_automated => true];
    }

    public function testDisabledFlagDoesNotScheduleReminders(): void
    {
        $this->setFeatureFlags([Manager::user_anonymization_automated => false]);
        $transport = new InMemoryTransport();
        self::getContainer()->set('test.messenger.transport.anonymization_reminders', $transport);
        $application = new Application(self::$kernel);
        $tester = new CommandTester($application->find('capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('feature must be enabled', $tester->getDisplay());
        self::assertCount(0, $transport->getSent());
    }

    public function testReportsWhenThereAreNoRemindersToSchedule(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $transport = new InMemoryTransport();
        self::getContainer()->set('test.messenger.transport.anonymization_reminders', $transport);
        $tester = $this->createCommandTester('capco:send_anonymize_users_reminder_email_command');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Scheduling complete: 0 users and 0 participants queued.', $tester->getDisplay());
        self::assertCount(0, $transport->getSent());
    }

    public function testDisplaysActualProgressWhenFewerProfilesAreScheduledThanInitiallyCounted(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->method('countInactiveUsersForReminder')->willReturn(3);
        $users->method('findInactiveUsersEmailAndAnonToken')->willReturnOnConsecutiveCalls([['id' => 'user-1']], []);
        $participants = $this->createMock(ParticipantRepository::class);
        $participants->method('countInactiveParticipantsForReminder')->willReturn(0);
        $participants->method('findInactiveParticipantsEmailAndAnonToken')->willReturn([]);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope($message));
        $manager = self::getContainer()->get(Manager::class);
        self::assertInstanceOf(Manager::class, $manager);
        $command = new SendAnonymizeUsersReminderEmailCommand(
            365,
            $users,
            $participants,
            $manager,
            new NullLogger(),
            $bus
        );
        $tester = new CommandTester($command);

        self::assertSame(Command::SUCCESS, $tester->execute(['--batchSize' => '1']));
        self::assertStringContainsString('1/3', $tester->getDisplay());
        self::assertStringNotContainsString('3/3', $tester->getDisplay());
        self::assertStringContainsString('Scheduling complete: 1 users and 0 participants queued.', $tester->getDisplay());
    }

    public function testSchedulesParticipantsInSeparateBatches(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $participants = [];
        foreach (['first', 'second', 'third'] as $name) {
            $participant = (new Participant())
                ->setToken('scheduler-' . $name)
                ->setEmail($name . '@example.test')
                ->setLastContributedAt(new \DateTime('1904-05-17'))
                ->setAnonymizationReminderEmailToken('token-' . $name)
            ;
            $this->entityManager->persist($participant);
            $participants[] = $participant;
        }
        $this->entityManager->flush();
        $transport = new InMemoryTransport();
        self::getContainer()->set('test.messenger.transport.anonymization_reminders', $transport);
        $application = new Application(self::$kernel);
        $tester = new CommandTester($application->find('capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--batchSize' => '2']));
        self::assertStringContainsString('3/3', $tester->getDisplay());
        self::assertStringContainsString('Scheduling complete: 0 users and 3 participants queued.', $tester->getDisplay());
        $envelopes = $transport->getSent();
        self::assertCount(2, $envelopes);
        $first = $envelopes[0]->getMessage();
        $second = $envelopes[1]->getMessage();
        self::assertInstanceOf(AnonymizationReminderMessage::class, $first);
        self::assertInstanceOf(AnonymizationReminderMessage::class, $second);
        self::assertCount(2, $first->participantIds);
        self::assertCount(1, $second->participantIds);
        self::assertEqualsCanonicalizing(array_map(static fn ($participant): string => $participant->getId(), $participants), array_merge($first->participantIds, $second->participantIds));
        self::assertSame([], $first->userIds);
    }

    public function testSchedulesReminderProcessingWithoutSendingMail(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $ids = [];
        foreach (['first', 'second', 'third'] as $name) {
            $user = (new User())->setUsername('scheduler-' . $name)->setEmail($name . '@example.test')->setEnabled(true)->setCreatedAt(new \DateTime('1904-05-17'));
            $user->clearLastLogin();
            $user->setAnonymizationReminderEmailToken('token-' . $name);
            $this->entityManager->persist($user);
            $ids[] = $user;
        }
        $this->entityManager->flush();
        $transport = new InMemoryTransport();
        self::getContainer()->set('test.messenger.transport.anonymization_reminders', $transport);
        $mailChimpClient = $this->createMock(MailChimpClient::class);
        $mailChimpClient->expects(self::never())->method('sendSingleMessage');
        $mailChimpClient->expects(self::never())->method('wasMessageSent');
        self::getContainer()->set(MailChimpClient::class, $mailChimpClient);
        $application = new Application(self::$kernel);
        $tester = new CommandTester($application->find('capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--batchSize' => '2']), $tester->getDisplay());
        self::assertStringContainsString('3/3', $tester->getDisplay());
        self::assertStringContainsString('Scheduling complete: 3 users and 0 participants queued.', $tester->getDisplay());
        $envelopes = $transport->getSent();
        self::assertCount(2, $envelopes);
        $first = $envelopes[0]->getMessage();
        $second = $envelopes[1]->getMessage();
        self::assertInstanceOf(AnonymizationReminderMessage::class, $first);
        self::assertInstanceOf(AnonymizationReminderMessage::class, $second);
        self::assertCount(2, $first->userIds);
        self::assertCount(1, $second->userIds);
        self::assertEqualsCanonicalizing(array_map(static fn ($user): string => $user->getId(), $ids), array_merge($first->userIds, $second->userIds));
        self::assertSame([], $first->participantIds);
    }

    public function testUsesCreationDateForUsersWithoutLogin(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement('UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $old = (new User())->setUsername('no-login-old')->setEmail('no-login-old@example.test')->setCreatedAt(new \DateTime('1904-05-17'));
        $recent = (new User())->setUsername('no-login-recent')->setEmail('no-login-recent@example.test')->setCreatedAt(new \DateTime());
        $old->clearLastLogin();
        $recent->clearLastLogin();
        $this->entityManager->persist($old);
        $this->entityManager->persist($recent);
        $this->entityManager->flush();

        $transport = new InMemoryTransport();
        self::getContainer()->set('test.messenger.transport.anonymization_reminders', $transport);
        $tester = $this->createCommandTester('capco:send_anonymize_users_reminder_email_command');
        self::assertSame(Command::SUCCESS, $tester->execute([]), $tester->getDisplay());

        $envelopes = $transport->getSent();
        self::assertCount(1, $envelopes);
        $message = $envelopes[0]->getMessage();
        self::assertInstanceOf(AnonymizationReminderMessage::class, $message);
        self::assertSame([$old->getId()], $message->userIds);
    }
}
