<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\MailingListUser;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantPhoneVerificationSms;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Logging\SQLLogger;
use PHPUnit\Framework\Assert;
use Symfony\Component\Console\Command\Command;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises CLI refusals, dry-run and reloaded SQL effects with transactional fixtures and
 * restored feature flags; Elasticsearch is outside this test scope.
 */
class AnonymizeUsersAutomatedCommandTest extends DatabaseCommandTestCase
{
    private const COMMAND = 'capco:anonymize_users_automated';

    public static function featureFlagOverrides(): array
    {
        return [Manager::user_anonymization_automated => true];
    }

    public function testAnonymizesOnlyInactiveUserInsideExplicitDateRange(): void
    {
        $userInsideRange = $this->entityManager->find(className: User::class, id: 'user190');
        $userOutsideRange = $this->entityManager->find(className: User::class, id: 'user191');
        $userAfterRange = $this->entityManager->find(className: User::class, id: 'user192');
        self::assertInstanceOf(User::class, $userInsideRange);
        self::assertInstanceOf(User::class, $userOutsideRange);
        self::assertInstanceOf(User::class, $userAfterRange);

        $userInsideRange->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-01 00:00:00'));
        $userInsideRange->setAnonymizedAt(anonymizedAt: null);
        $userInsideRange->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $userOutsideRange->setLastLogin(lastLogin: new \DateTime(datetime: '2019-12-31 23:59:59'));
        $userOutsideRange->setAnonymizedAt(anonymizedAt: null);
        $userAfterRange->setLastLogin(lastLogin: new \DateTime(datetime: '2020-02-01 00:00:00'));
        $userAfterRange->setAnonymizedAt(anonymizedAt: null);
        $outsideRangeEmail = $userOutsideRange->getEmail();
        $afterRangeEmail = $userAfterRange->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString(
            'Explicit date range: 2020-01-01 to 2020-01-31',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $userInsideRange = $this->entityManager->find(className: User::class, id: 'user190');
        $userOutsideRange = $this->entityManager->find(className: User::class, id: 'user191');
        $userAfterRange = $this->entityManager->find(className: User::class, id: 'user192');
        self::assertInstanceOf(User::class, $userInsideRange);
        self::assertInstanceOf(User::class, $userOutsideRange);
        self::assertInstanceOf(User::class, $userAfterRange);
        self::assertNotNull($userInsideRange->getAnonymizedAt());
        self::assertNull($userInsideRange->getEmail());
        self::assertNull($userOutsideRange->getAnonymizedAt());
        self::assertSame($outsideRangeEmail, $userOutsideRange->getEmail());
        self::assertNull($userAfterRange->getAnonymizedAt());
        self::assertSame($afterRangeEmail, $userAfterRange->getEmail());
    }

    /**
     * @dataProvider provideActivityDates
     */
    public function testUsesCreationDateOnlyWhenLastLoginIsMissing(
        string $createdAt,
        ?string $lastLogin,
        bool $withDateRange,
        bool $expectedAnonymized
    ): void {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setCreatedAt(createdAt: new \DateTime(datetime: $createdAt));
        $user->clearLastLogin();
        if (null !== $lastLogin) {
            $user->setLastLogin(lastLogin: new \DateTime(datetime: $lastLogin));
        }
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: $withDateRange ? [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ] : []);

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode(), $commandTester->getDisplay());
        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertSame($expectedAnonymized, null !== $user->getAnonymizedAt());
        self::assertSame($expectedAnonymized ? null : $email, $user->getEmail());
    }

    /**
     * @return iterable<string, array{string, ?string, bool, bool}>
     */
    public static function provideActivityDates(): iterable
    {
        yield 'old account without login' => ['2020-01-01', null, false, true];

        yield 'recent account without login' => ['now', null, false, false];

        yield 'recent login takes precedence' => ['2020-01-01', 'now', false, false];

        yield 'creation at range start' => ['2020-01-01', null, true, true];

        yield 'creation at range end' => ['2020-01-31 23:59:59', null, true, true];

        yield 'creation before range' => ['2019-12-31 23:59:59', null, true, false];

        yield 'creation after range' => ['2020-02-01', null, true, false];

        yield 'login outside range takes precedence' => ['2020-01-01', '2020-02-01', true, false];
    }

    public function testRejectsAnExplicitDateRangeWithAMissingBoundary(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
        ]);

        self::assertSame(Command::INVALID, $commandTester->getStatusCode());
        self::assertStringContainsString(
            'The --startAt and --endAt options must be used together.',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }

    public function testRejectsAnExplicitDateRangeWithAnInvalidDate(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-02-30',
            '--endAt' => '2020-03-31',
        ]);

        self::assertSame(Command::INVALID, $commandTester->getStatusCode());
        self::assertStringContainsString(
            'The --startAt and --endAt options must use the Y-m-d format.',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }

    public function testRejectsAnInvertedExplicitDateRange(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-02-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(Command::INVALID, $commandTester->getStatusCode());
        self::assertStringContainsString(
            'The --startAt option must be earlier than or equal to --endAt.',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }

    public function testAnonymizesAnAbandonedParticipantDespiteMissingReminder(): void
    {
        $participant = (new Participant())
            ->setToken(token: 'abandoned-participation')
            ->setEmail(email: 'abandoned-participation@example.com')
        ;
        $participant->setCreatedAt(createdAt: new \DateTime(datetime: '1903-05-17'));
        $this->entityManager->persist($participant);
        $this->entityManager->flush();
        $id = $participant->getId();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => '1903-05-17',
            '--endAt' => '1903-05-17',
        ]));

        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertTrue($participant->isAnonymized());
        self::assertNull($participant->getEmail());
    }

    /** @dataProvider participantReminderDates */
    public function testWaitsForTheFullParticipantReminderPeriod(?string $sentAt, bool $expectedAnonymized, ?string $confirmationToken = null): void
    {
        $participant = (new Participant())
            ->setToken(token: 'participant-reminder-period')
            ->setEmail(email: 'participant-reminder-period@example.com')
            ->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '1902-01-31'))
            ->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $sentAt ? new \DateTime(datetime: $sentAt) : null)
            ->setConfirmationToken(confirmationToken: $confirmationToken)
        ;
        $this->entityManager->persist($participant);
        $this->entityManager->flush();
        $id = $participant->getId();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => '1902-01-31',
            '--endAt' => '1902-01-31',
        ]));

        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertSame($expectedAnonymized, $participant->isAnonymized());
    }

    /** @return iterable<string, array{?string, bool, 2?: string}> */
    public static function participantReminderDates(): iterable
    {
        yield 'reminder not sent' => [null, false];

        yield 'reminder still recent' => ['-1 day', false];

        yield 'reaction period expired' => ['-30 days', true];

        yield 'recent reminder with a pending email change' => ['-1 day', false, 'pending-email-change'];

        yield 'expired reaction period with a pending email change' => ['-30 days', true, 'pending-email-change'];
    }

    /** @dataProvider participantActivityStates */
    public function testRechecksParticipantActivityBeforeApplyingAnonymization(bool $alreadyContributed): void
    {
        $participant = (new Participant())
            ->setToken(token: 'participant-active-during-purge')
            ->setEmail(email: 'participant-active-during-purge@example.com')
            ->setLastContributedAt(lastContributedAt: $alreadyContributed ? new \DateTime(datetime: '1904-06-02') : null)
            ->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $alreadyContributed ? new \DateTime(datetime: '-30 days') : null)
        ;
        $participant->setCreatedAt(createdAt: new \DateTime(datetime: '1904-06-02'));
        $this->entityManager->persist($participant);
        $this->entityManager->flush();
        $id = $participant->getId();
        $connection = $this->entityManager->getConnection();
        $renewed = false;
        $logger = new class(renewActivity: static function () use ($connection, $id, &$renewed): void {
            $connection->update(table: 'participant', data: [
                'last_contributed_at' => (new \DateTime())->format(format: 'Y-m-d H:i:s'),
                'anonymization_reminder_email_sent_at' => null,
            ], criteria: ['id' => $id]);
            $renewed = true;
        }) implements SQLLogger {
            public function __construct(private readonly \Closure $renewActivity) {}

            public function startQuery($sql, ?array $params = null, ?array $types = null): void
            {
                if (str_starts_with(haystack: $sql, needle: 'INSERT INTO matching_participants' . "\n")) {
                    Assert::assertStringEndsWith('FOR UPDATE', $sql);
                    ($this->renewActivity)();
                }
            }

            public function stopQuery(): void {}
        };

        $configuration = $connection->getConfiguration();
        $previousLogger = $configuration->getSQLLogger();
        $configuration->setSQLLogger(logger: $logger);

        try {
            $command = $this->createCommandTester(commandName: self::COMMAND);
            self::assertSame(Command::SUCCESS, $command->execute(input: [
                '--startAt' => '1904-06-02',
                '--endAt' => '1904-06-02',
            ]), $command->getDisplay());
        } finally {
            $configuration->setSQLLogger(logger: $previousLogger);
        }
        self::assertTrue($renewed);

        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertFalse($participant->isAnonymized());
        self::assertSame('participant-active-during-purge@example.com', $participant->getEmail());
    }

    /** @return iterable<string, array{bool}> */
    public static function participantActivityStates(): iterable
    {
        yield 'existing participant activity' => [true];

        yield 'previously abandoned journey' => [false];
    }

    public function testAnonymizesOnlyInactiveParticipantInsideExplicitDateRange(): void
    {
        $participantInsideRange = $this->entityManager->find(className: Participant::class, id: 'participant3');
        $participantOutsideRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign1'
        );
        $participantAtEndOfRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign2'
        );
        $participantAfterRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign3'
        );
        self::assertInstanceOf(Participant::class, $participantInsideRange);
        self::assertInstanceOf(Participant::class, $participantOutsideRange);
        self::assertInstanceOf(Participant::class, $participantAtEndOfRange);
        self::assertInstanceOf(Participant::class, $participantAfterRange);

        $participantInsideRange->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2020-01-01 00:00:00'));
        $participantInsideRange->setAnonymizedAt(anonymizedAt: null);
        $participantInsideRange->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $participantOutsideRange->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2019-12-31 23:59:59'));
        $participantOutsideRange->setAnonymizedAt(anonymizedAt: null);
        $participantOutsideRange->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $participantAtEndOfRange->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2020-01-31 23:59:59'));
        $participantAtEndOfRange->setAnonymizedAt(anonymizedAt: null);
        $participantAtEndOfRange->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $participantAfterRange->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2020-02-01 00:00:00'));
        $participantAfterRange->setAnonymizedAt(anonymizedAt: null);
        $participantAfterRange->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $outsideRangeEmail = $participantOutsideRange->getEmail();
        $afterRangeEmail = $participantAfterRange->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $participantInsideRange = $this->entityManager->find(className: Participant::class, id: 'participant3');
        $participantOutsideRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign1'
        );
        $participantAtEndOfRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign2'
        );
        $participantAfterRange = $this->entityManager->find(
            className: Participant::class,
            id: 'participantEmailingCampaign3'
        );
        self::assertInstanceOf(Participant::class, $participantInsideRange);
        self::assertInstanceOf(Participant::class, $participantOutsideRange);
        self::assertInstanceOf(Participant::class, $participantAtEndOfRange);
        self::assertInstanceOf(Participant::class, $participantAfterRange);
        self::assertNotNull($participantInsideRange->getAnonymizedAt());
        self::assertNull($participantInsideRange->getEmail());
        self::assertNull($participantOutsideRange->getAnonymizedAt());
        self::assertSame($outsideRangeEmail, $participantOutsideRange->getEmail());
        self::assertNotNull($participantAtEndOfRange->getAnonymizedAt());
        self::assertNull($participantAtEndOfRange->getEmail());
        self::assertNull($participantAfterRange->getAnonymizedAt());
        self::assertSame($afterRangeEmail, $participantAfterRange->getEmail());
    }

    public function testExplicitDateRangeOnlyAnonymizesAnonymousDebateArgumentsInsideRange(): void
    {
        $argumentInsideRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'DebateAnonymousArgumentFor1'
        );
        $argumentOutsideRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'DebateAnonymousArgumentAgainst1'
        );
        $argumentAfterRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'daaEmailingFor'
        );
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentInsideRange);
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentOutsideRange);
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentAfterRange);

        $argumentInsideRange->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-31 23:59:59'));
        $argumentInsideRange->setEmail(email: 'inside-range@example.com');
        $argumentInsideRange->setUsername(username: 'Inside range');
        $argumentInsideRange->setConsentInternalCommunication(consentInternalCommunication: true);
        $argumentOutsideRange->setCreatedAt(createdAt: new \DateTime(datetime: '2019-12-31 23:59:59'));
        $argumentOutsideRange->setEmail(email: 'outside-range@example.com');
        $argumentOutsideRange->setUsername(username: 'Outside range');
        $argumentOutsideRange->setConsentInternalCommunication(consentInternalCommunication: true);
        $argumentAfterRange->setCreatedAt(createdAt: new \DateTime(datetime: '2020-02-01 00:00:00'));
        $argumentAfterRange->setEmail(email: 'after-range@example.com');
        $argumentAfterRange->setUsername(username: 'After range');
        $argumentAfterRange->setConsentInternalCommunication(consentInternalCommunication: true);
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $argumentInsideRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'DebateAnonymousArgumentFor1'
        );
        $argumentOutsideRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'DebateAnonymousArgumentAgainst1'
        );
        $argumentAfterRange = $this->entityManager->find(
            className: DebateAnonymousArgument::class,
            id: 'daaEmailingFor'
        );
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentInsideRange);
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentOutsideRange);
        self::assertInstanceOf(DebateAnonymousArgument::class, $argumentAfterRange);
        self::assertSame('', $argumentInsideRange->getEmail());
        self::assertSame('global.user.anonymized', $argumentInsideRange->getUsername());
        self::assertFalse($argumentInsideRange->isConsentInternalCommunication());
        self::assertSame('outside-range@example.com', $argumentOutsideRange->getEmail());
        self::assertSame('Outside range', $argumentOutsideRange->getUsername());
        self::assertTrue($argumentOutsideRange->isConsentInternalCommunication());
        self::assertSame('after-range@example.com', $argumentAfterRange->getEmail());
        self::assertSame('After range', $argumentAfterRange->getUsername());
        self::assertTrue($argumentAfterRange->isConsentInternalCommunication());
    }

    public function testDryRunCountsMatchingIdentitiesWithoutAnonymizingThem(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertInstanceOf(User::class, $user);
        self::assertInstanceOf(Participant::class, $participant);

        $user->setLastLogin(lastLogin: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $participant->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $participant->setAnonymizedAt(anonymizedAt: null);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $userEmail = $user->getEmail();
        $participantEmail = $participant->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '1901-02-03',
            '--endAt' => '1901-02-03',
            '--dry-run' => true,
        ]);

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString('Users to anonymize: 1', $commandTester->getDisplay());
        self::assertStringContainsString('Participants to anonymize: 1', $commandTester->getDisplay());
        self::assertStringContainsString('Total people to anonymize: 2', $commandTester->getDisplay());
        self::assertStringContainsString('No data was changed.', $commandTester->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertInstanceOf(User::class, $user);
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($userEmail, $user->getEmail());
        self::assertNull($participant->getAnonymizedAt());
        self::assertSame($participantEmail, $participant->getEmail());
    }

    /** @dataProvider participantContactability */
    public function testDryRunMatchesPurgeAfterParticipantActivityInvalidatesAReminder(bool $contactable): void
    {
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertInstanceOf(Participant::class, $participant);
        $participant->setEmail(email: $contactable ? 'participant@example.test' : null);
        $participant->setConfirmationToken(confirmationToken: null);
        $participant->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'participant-reminder-token');
        $participant->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $participant->setAnonymizedAt(anonymizedAt: null);
        $this->entityManager->flush();
        $this->entityManager->getConnection()->update(table: 'participant', data: [
            'anonymization_reminder_email_sent_at' => '1901-02-02 12:00:00',
            'anonymization_eligibility_at' => '1901-03-05 12:00:00',
        ], criteria: ['id' => $participant->getId()]);

        $options = ['--startAt' => '1901-02-03', '--endAt' => '1901-02-03'];
        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: $options + ['--dry-run' => true]));
        self::assertStringContainsString('Participants to anonymize: ' . ($contactable ? '0' : '1'), $commandTester->getDisplay());

        self::assertSame(Command::SUCCESS, $commandTester->execute(input: $options));
        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertSame(!$contactable, null !== $participant->getAnonymizedAt());
    }

    /** @return iterable<string, array{bool}> */
    public static function participantContactability(): iterable
    {
        yield 'contactable' => [true];

        yield 'without email' => [false];
    }

    public function testKeepsScheduledInactivityModeWhenNoDateRangeIsProvided(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString(
            'Scheduled inactivity mode',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNotNull($user->getAnonymizedAt());
    }

    public function testDoesNotAnonymizeAContactableUserWithoutAnEligibilityDate(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => '1901-02-03',
            '--endAt' => '1901-02-03',
        ]), $commandTester->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }

    public function testDoesNotAnonymizeAContactableParticipantWithoutAnEligibilityDate(): void
    {
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertInstanceOf(Participant::class, $participant);
        $participant->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $participant->setAnonymizedAt(anonymizedAt: null);
        $participant->setConfirmationToken(confirmationToken: null);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: null);
        $participant->setAnonymizationEligibilityAt(anonymizationEligibilityAt: null);
        $participant->setAnonymizationReminderEmailToken(anonymizationReminderEmailToken: 'participant-reminder-token');
        $email = $participant->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => '1901-02-03',
            '--endAt' => '1901-02-03',
        ]), $commandTester->getDisplay());

        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant3');
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNull($participant->getAnonymizedAt());
        self::assertSame($email, $participant->getEmail());
    }

    public function testReusesALegacyUserReminderWithTheConfiguredReactionPeriod(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '1901-02-03 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-365 days'));
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: null);
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => '1901-02-03',
            '--endAt' => '1901-02-03',
        ]), $commandTester->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNotNull($user->getAnonymizedAt());
        self::assertNotNull($user->getAnonymizationEligibilityAt());
    }

    public function testCancelsAnOldReminderCycleWhenTheUserLoggedInAfterIt(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '-400 days'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-401 days'));
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-390 days'));
        $email = $user->getEmail();
        $this->entityManager->flush();

        $day = $user->getLastLogin()?->format(format: 'Y-m-d');
        self::assertIsString($day);
        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $commandTester->execute(input: [
            '--startAt' => $day,
            '--endAt' => $day,
        ]), $commandTester->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
        self::assertNull($user->getAnonymizationReminderEmailSentAt());
        self::assertNull($user->getAnonymizationEligibilityAt());
    }

    public function testExplicitDateRangeIncludesTheWholeEndDate(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-31 23:59:59'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-31',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNotNull($user->getAnonymizedAt());
    }

    public function testExplicitDateRangeCannotBroadenInactivityEligibility(): void
    {
        $recentUser = $this->entityManager->find(className: User::class, id: 'user190');
        $userWithoutLastLogin = $this->entityManager->find(className: User::class, id: 'user191');
        self::assertInstanceOf(User::class, $recentUser);
        self::assertInstanceOf(User::class, $userWithoutLastLogin);

        $recentLastLogin = new \DateTime(datetime: '-30 days');
        $recentUser->setLastLogin(lastLogin: $recentLastLogin);
        $recentUser->setAnonymizedAt(anonymizedAt: null);
        $userWithoutLastLogin->clearLastLogin();
        $userWithoutLastLogin->setAnonymizedAt(anonymizedAt: null);
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => (clone $recentLastLogin)->modify(modifier: '-1 day')->format(format: 'Y-m-d'),
            '--endAt' => (clone $recentLastLogin)->modify(modifier: '+1 day')->format(format: 'Y-m-d'),
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $recentUser = $this->entityManager->find(className: User::class, id: 'user190');
        $userWithoutLastLogin = $this->entityManager->find(className: User::class, id: 'user191');
        self::assertInstanceOf(User::class, $recentUser);
        self::assertInstanceOf(User::class, $userWithoutLastLogin);
        self::assertNull($recentUser->getAnonymizedAt());
        self::assertNull($userWithoutLastLogin->getAnonymizedAt());
    }

    public function testExplicitDateRangePreservesExistingAccountSafeguards(): void
    {
        $administrator = $this->entityManager->find(className: User::class, id: 'userAdmin');
        $mediator = $this->entityManager->find(className: User::class, id: 'userMediator');
        $organizationMember = $this->entityManager->find(className: User::class, id: 'user101');
        $alreadyAnonymizedUser = $this->entityManager->find(className: User::class, id: 'user193');
        self::assertInstanceOf(User::class, $administrator);
        self::assertInstanceOf(User::class, $mediator);
        self::assertInstanceOf(User::class, $organizationMember);
        self::assertInstanceOf(User::class, $alreadyAnonymizedUser);

        $administrator->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $administrator->setAnonymizedAt(anonymizedAt: null);
        $mediator->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $mediator->setAnonymizedAt(anonymizedAt: null);
        $organizationMember->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $organizationMember->setAnonymizedAt(anonymizedAt: null);
        $alreadyAnonymizedAt = new \DateTime(datetime: '2019-01-01 00:00:00');
        $alreadyAnonymizedUser->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $alreadyAnonymizedUser->setAnonymizedAt(anonymizedAt: $alreadyAnonymizedAt);
        $alreadyAnonymizedEmail = $alreadyAnonymizedUser->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $administrator = $this->entityManager->find(className: User::class, id: 'userAdmin');
        $mediator = $this->entityManager->find(className: User::class, id: 'userMediator');
        $organizationMember = $this->entityManager->find(className: User::class, id: 'user101');
        $alreadyAnonymizedUser = $this->entityManager->find(className: User::class, id: 'user193');
        self::assertInstanceOf(User::class, $administrator);
        self::assertInstanceOf(User::class, $mediator);
        self::assertInstanceOf(User::class, $organizationMember);
        self::assertInstanceOf(User::class, $alreadyAnonymizedUser);
        self::assertNull($administrator->getAnonymizedAt());
        self::assertNull($mediator->getAnonymizedAt());
        self::assertNull($organizationMember->getAnonymizedAt());
        self::assertSame(
            $alreadyAnonymizedAt->format(format: 'Y-m-d H:i:s'),
            $alreadyAnonymizedUser->getAnonymizedAt()?->format(format: 'Y-m-d H:i:s')
        );
        self::assertSame($alreadyAnonymizedEmail, $alreadyAnonymizedUser->getEmail());
    }

    public function testExplicitDateRangeReusesExistingCleanupAndPreservesAssociatedContent(): void
    {
        $contentAuthor = $this->entityManager->find(className: User::class, id: 'user160');
        $mailingListMember = $this->entityManager->find(className: User::class, id: 'user18');
        self::assertInstanceOf(User::class, $contentAuthor);
        self::assertInstanceOf(User::class, $mailingListMember);

        $contentAuthor->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $contentAuthor->setAnonymizedAt(anonymizedAt: null);
        $contentAuthor->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $mailingListMember->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $mailingListMember->setAnonymizedAt(anonymizedAt: null);
        $mailingListMember->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $proposalRepository = $this->entityManager->getRepository(Proposal::class);
        $mailingListUserRepository = $this->entityManager->getRepository(MailingListUser::class);
        $proposalCount = $proposalRepository->count(criteria: ['author' => $contentAuthor]);
        self::assertGreaterThan(0, $proposalCount);
        self::assertGreaterThan(0, $mailingListUserRepository->count(criteria: ['user' => $mailingListMember]));
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $contentAuthor = $this->entityManager->find(className: User::class, id: 'user160');
        $mailingListMember = $this->entityManager->find(className: User::class, id: 'user18');
        self::assertInstanceOf(User::class, $contentAuthor);
        self::assertInstanceOf(User::class, $mailingListMember);
        self::assertNull($contentAuthor->getEmail());
        self::assertSame('global.user.anonymized', $contentAuthor->getUsername());
        self::assertSame($proposalCount, $proposalRepository->count(criteria: ['author' => $contentAuthor]));
        self::assertSame(0, $mailingListUserRepository->count(criteria: ['user' => $mailingListMember]));
    }

    public function testOverlappingExplicitDateRangeCanBeRunAgainSafely(): void
    {
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: new \DateTime(datetime: '-1 day'));
        $this->entityManager->flush();

        $options = [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ];
        $firstRun = $this->createCommandTester(commandName: self::COMMAND);
        $firstRun->execute(input: $options);
        self::assertSame(0, $firstRun->getStatusCode(), $firstRun->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $anonymizedAt = $user->getAnonymizedAt();
        self::assertNotNull($anonymizedAt);

        $secondRun = $this->createCommandTester(commandName: self::COMMAND);
        $secondRun->execute(input: $options);
        self::assertSame(0, $secondRun->getStatusCode(), $secondRun->getDisplay());

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertSame(
            $anonymizedAt->format(format: 'Y-m-d H:i:s'),
            $user->getAnonymizedAt()?->format(format: 'Y-m-d H:i:s')
        );
    }

    public function testExplicitDateRangeCleansParticipantLinksAndPreservesAssociatedContent(): void
    {
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant2');
        self::assertInstanceOf(Participant::class, $participant);
        $participant->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $participant->setAnonymizedAt(anonymizedAt: null);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '-30 days'));
        $smsRepository = $this->entityManager->getRepository(ParticipantPhoneVerificationSms::class);
        $replyRepository = $this->entityManager->getRepository(Reply::class);
        $replyCount = $replyRepository->count(criteria: ['participant' => $participant]);
        self::assertGreaterThan(0, $smsRepository->count(criteria: ['participant' => $participant]));
        self::assertGreaterThan(0, $replyCount);
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());

        $this->entityManager->clear();
        $participant = $this->entityManager->find(className: Participant::class, id: 'participant2');
        self::assertInstanceOf(Participant::class, $participant);
        self::assertNotNull($participant->getAnonymizedAt());
        self::assertNull($participant->getEmail());
        self::assertSame(0, $smsRepository->count(criteria: ['participant' => $participant]));
        self::assertSame($replyCount, $replyRepository->count(criteria: ['participant' => $participant]));
    }

    public function testInactiveFeatureFlagPreventsExplicitDateRangeMutation(): void
    {
        $this->setFeatureFlags(overrides: [Manager::user_anonymization_automated => false]);
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: [
            '--startAt' => '2020-01-01',
            '--endAt' => '2020-01-31',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString(
            Manager::user_anonymization_automated . ' feature must be enabled',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }

    public function testInactiveFeatureFlagPreventsScheduledModeMutation(): void
    {
        $this->setFeatureFlags(overrides: [Manager::user_anonymization_automated => false]);
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        $user->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-15 12:00:00'));
        $user->setAnonymizedAt(anonymizedAt: null);
        $email = $user->getEmail();
        $this->entityManager->flush();

        $commandTester = $this->createCommandTester(commandName: self::COMMAND);
        $commandTester->execute(input: []);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString(
            Manager::user_anonymization_automated . ' feature must be enabled',
            $commandTester->getDisplay()
        );

        $this->entityManager->clear();
        $user = $this->entityManager->find(className: User::class, id: 'user190');
        self::assertInstanceOf(User::class, $user);
        self::assertNull($user->getAnonymizedAt());
        self::assertSame($email, $user->getEmail());
    }
}
