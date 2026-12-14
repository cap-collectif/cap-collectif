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
        $this->setFeatureFlags(overrides: [Manager::user_anonymization_automated => false]);
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.anonymization_reminders', service: $transport);
        $application = new Application(kernel: self::$kernel);
        $tester = new CommandTester(command: $application->find(name: 'capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute(input: []));
        self::assertStringContainsString('feature must be enabled', $tester->getDisplay());
        self::assertCount(0, $transport->getSent());
    }

    public function testReportsWhenThereAreNoRemindersToSchedule(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.anonymization_reminders', service: $transport);
        $tester = $this->createCommandTester(commandName: 'capco:send_anonymize_users_reminder_email_command');

        self::assertSame(Command::SUCCESS, $tester->execute(input: []));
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
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope(message: $message));
        $manager = self::getContainer()->get(id: Manager::class);
        self::assertInstanceOf(Manager::class, $manager);
        $command = new SendAnonymizeUsersReminderEmailCommand(
            anonymizationInactivityDays: 365,
            userRepository: $users,
            participantRepository: $participants,
            manager: $manager,
            logger: new NullLogger(),
            bus: $bus
        );
        $tester = new CommandTester(command: $command);

        self::assertSame(Command::SUCCESS, $tester->execute(input: ['--batchSize' => '1']));
        self::assertStringContainsString('1/3', $tester->getDisplay());
        self::assertStringNotContainsString('3/3', $tester->getDisplay());
        self::assertStringContainsString('Scheduling complete: 1 users and 0 participants queued.', $tester->getDisplay());
    }

    public function testSchedulesParticipantsInSeparateBatches(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $participants = [];
        foreach (['first', 'second', 'third'] as $name) {
            $participant = (new Participant())
                ->setToken(token: 'scheduler-' . $name)
                ->setEmail(email: $name . '@example.test')
                ->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '1904-05-17'))
                ->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'token-' . $name)
            ;
            $this->entityManager->persist($participant);
            $participants[] = $participant;
        }
        $this->entityManager->flush();
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.anonymization_reminders', service: $transport);
        $application = new Application(kernel: self::$kernel);
        $tester = new CommandTester(command: $application->find(name: 'capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute(input: ['--batchSize' => '2']));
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
        $transform = static fn ($participant): string => $participant->getId();

        $mappedParticipants = [];

        foreach ($participants as $key => $participant2) {
            $mappedParticipants[$key] = $transform(participant: $participant2);
        }

        self::assertEqualsCanonicalizing($mappedParticipants, array_merge($first->participantIds, $second->participantIds));
        self::assertSame([], $first->userIds);
    }

    public function testSchedulesReminderProcessingWithoutSendingMail(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $ids = [];
        foreach (['first', 'second', 'third'] as $name) {
            $user = (new User())->setUsername(username: 'scheduler-' . $name)->setEmail(email: $name . '@example.test')->setEnabled(enabled: true)->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'));
            $user->clearLastLogin();
            $user->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'token-' . $name);
            $this->entityManager->persist($user);
            $ids[] = $user;
        }
        $this->entityManager->flush();
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.anonymization_reminders', service: $transport);
        $mailChimpClient = $this->createMock(MailChimpClient::class);
        $mailChimpClient->expects(self::never())->method('sendSingleMessage');
        $mailChimpClient->expects(self::never())->method('wasMessageSent');
        self::getContainer()->set(id: MailChimpClient::class, service: $mailChimpClient);
        $application = new Application(kernel: self::$kernel);
        $tester = new CommandTester(command: $application->find(name: 'capco:send_anonymize_users_reminder_email_command'));

        self::assertSame(Command::SUCCESS, $tester->execute(input: ['--batchSize' => '2']), $tester->getDisplay());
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
        $transform = static fn ($user): string => $user->getId();

        $mappedIds = [];

        foreach ($ids as $key => $user2) {
            $mappedIds[$key] = $transform(user: $user2);
        }

        self::assertEqualsCanonicalizing($mappedIds, array_merge($first->userIds, $second->userIds));
        self::assertSame([], $first->participantIds);
    }

    public function testUsesCreationDateForUsersWithoutLogin(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement(sql: 'UPDATE participant SET anonymization_reminder_email_sent_at = NOW()');
        $connection->executeStatement(sql: 'UPDATE fos_user SET anonymization_reminder_email_sent_at = NOW()');
        $old = (new User())->setUsername(username: 'no-login-old')->setEmail(email: 'no-login-old@example.test')->setCreatedAt(createdAt: new \DateTime(datetime: '1904-05-17'));
        $recent = (new User())->setUsername(username: 'no-login-recent')->setEmail(email: 'no-login-recent@example.test')->setCreatedAt(createdAt: new \DateTime());
        $old->clearLastLogin();
        $recent->clearLastLogin();
        $this->entityManager->persist($old);
        $this->entityManager->persist($recent);
        $this->entityManager->flush();

        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.anonymization_reminders', service: $transport);
        $tester = $this->createCommandTester(commandName: 'capco:send_anonymize_users_reminder_email_command');
        self::assertSame(Command::SUCCESS, $tester->execute(input: []), $tester->getDisplay());

        $envelopes = $transport->getSent();
        self::assertCount(1, $envelopes);
        $message = $envelopes[0]->getMessage();
        self::assertInstanceOf(AnonymizationReminderMessage::class, $message);
        self::assertSame([$old->getId()], $message->userIds);
    }
}
