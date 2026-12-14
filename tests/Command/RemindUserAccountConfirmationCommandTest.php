<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Command\RemindUserAccountConfirmationCommand;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks reminder selection and repeated CLI execution with restored flags and transactional
 * scenario data.
 */
class RemindUserAccountConfirmationCommandTest extends MailerSnapshotCommandTestCase
{
    private Manager $featureManager;

    protected function setUp(): void
    {
        parent::setUp();

        $featureManager = self::getContainer()->get(id: Manager::class);
        \assert(assertion: $featureManager instanceof Manager);
        $this->featureManager = $featureManager;
    }

    public static function featureFlagOverrides(): array
    {
        return [Manager::remind_user_account_confirmation => true];
    }

    public function testRemindsEligibleUsersOnlyOnce(): void
    {
        $this->setRegistrationDate(userId: 'user_not_confirmed', relativeDate: '-2880 minutes');
        $this->setRegistrationDate(userId: 'userNotConfirmedWithContributions', relativeDate: '-2880 minutes');
        $this->setRegistrationDate(userId: 'user1', relativeDate: '-2880 minutes');

        $publishedMessages = $this->capturePublishedMessages();
        $commandTester = $this->createRemindCommandTester(publishedMessages: $publishedMessages);

        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString('2 user(s) reminded.', $commandTester->getDisplay());
        self::assertSame(
            ['userNotConfirmedWithContributions', 'user_not_confirmed'],
            $this->sortedReminderUserIds(payloads: $publishedMessages->payloadsForType(
                type: CapcoAppBundleMessagesTypes::USER_EMAIL_REMINDER
            ))
        );
        self::assertTrue($this->isUserReminded(userId: 'user_not_confirmed'));
        self::assertTrue($this->isUserReminded(userId: 'userNotConfirmedWithContributions'));

        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString('0 user(s) reminded.', $commandTester->getDisplay());
        self::assertCount(2, $publishedMessages->messages);
    }

    public function testRemindsOnlyUsersRegisteredBetweenOneDayAndOneWeekAgo(): void
    {
        $this->setRegistrationDate(userId: 'user_not_confirmed', relativeDate: '-25 minutes');
        $this->setRegistrationDate(userId: 'userNotConfirmedWithContributions', relativeDate: '-2880 minutes');
        $this->setRegistrationDate(userId: 'user1', relativeDate: '-78 minutes');
        $this->setRegistrationDate(userId: 'user2', relativeDate: '-25 minutes');

        $publishedMessages = $this->capturePublishedMessages();
        $commandTester = $this->createRemindCommandTester(publishedMessages: $publishedMessages);

        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString('1 user(s) reminded.', $commandTester->getDisplay());
        self::assertSame(
            ['userNotConfirmedWithContributions'],
            $this->sortedReminderUserIds(payloads: $publishedMessages->payloadsForType(
                type: CapcoAppBundleMessagesTypes::USER_EMAIL_REMINDER
            ))
        );
        self::assertFalse($this->isUserReminded(userId: 'user_not_confirmed'));
        self::assertTrue($this->isUserReminded(userId: 'userNotConfirmedWithContributions'));
    }

    private function setRegistrationDate(string $userId, string $relativeDate): void
    {
        $user = $this->entityManager->getRepository(User::class)->find(id: $userId);
        self::assertInstanceOf(User::class, $user);
        $user->setCreatedAt(createdAt: new \DateTime(datetime: $relativeDate));
        $this->entityManager->flush();
    }

    private function isUserReminded(string $userId): bool
    {
        $this->entityManager->clear();
        $user = $this->entityManager->getRepository(User::class)->find(id: $userId);
        self::assertInstanceOf(User::class, $user);

        return $user->getRemindedAccountConfirmationAfter24Hours();
    }

    /**
     * @param list<array<string, mixed>> $payloads
     *
     * @return list<string>
     */
    private function sortedReminderUserIds(array $payloads): array
    {
        $userIds = array_column(array: $payloads, column_key: 'userId');
        sort(array: $userIds);

        return $userIds;
    }

    private function createRemindCommandTester(PublishedMessageCapture $publishedMessages): CommandTester
    {
        $userRepository = self::getContainer()->get(id: UserRepository::class);
        \assert(assertion: $userRepository instanceof UserRepository);
        $logger = self::getContainer()->get(id: 'logger');
        \assert(assertion: $logger instanceof LoggerInterface);

        return new CommandTester(
            command: new RemindUserAccountConfirmationCommand(
                logger: $logger,
                entityManager: $this->entityManager,
                userRepository: $userRepository,
                toggleManager: $this->featureManager,
                publisher: $publishedMessages->publisher
            )
        );
    }
}
