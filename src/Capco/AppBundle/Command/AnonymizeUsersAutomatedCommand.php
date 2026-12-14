<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Toggle\Manager;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(name: 'capco:anonymize_users_automated', description: 'Anonymize users automated')]
class AnonymizeUsersAutomatedCommand extends Command
{
    private const STOP_WATCH_EVENT = 'ANONYMIZE_USERS';

    private readonly Connection $connection;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly int $anonymizationInactivityDays,
        private readonly int $anonymizationInactivityEmailReminderDays,
        private readonly Manager $manager,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
        $this->connection = $this->entityManager->getConnection();
    }

    protected function configure(): void
    {
        $this->addOption(
            name: 'startAt',
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Inclusive start date for the activity range (Y-m-d).'
        );
        $this->addOption(
            name: 'endAt',
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Inclusive end date for the activity range (Y-m-d).'
        );
        $this->addOption(
            name: 'dry-run',
            shortcut: null,
            mode: InputOption::VALUE_NONE,
            description: 'Count identities that would be anonymized without changing any data.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        if (!$this->manager->isActive(name: Manager::user_anonymization_automated)) {
            $this->logger->warning(message: Manager::user_anonymization_automated . ' feature must be enabled');
            $io->warning(message: Manager::user_anonymization_automated . ' feature must be enabled');

            return 0;
        }

        $limit = $this->anonymizationInactivityDays + $this->anonymizationInactivityEmailReminderDays;
        $now = new \DateTimeImmutable();
        $dateLimit = $now->modify(modifier: '-' . $limit . ' days');

        try {
            $dateRange = $this->resolveDateRange(input: $input);
        } catch (\InvalidArgumentException $exception) {
            $io->error(message: $exception->getMessage());

            return Command::INVALID;
        }

        if (null !== $dateRange) {
            $io->info(
                message: 'Explicit date range: '
                . $dateRange['inclusiveStart']->format(format: 'Y-m-d')
                . ' to '
                . $dateRange['exclusiveEnd']->modify(modifier: '-1 day')->format(format: 'Y-m-d')
            );
        } else {
            $io->info(message: 'Scheduled inactivity mode');
        }

        $stopwatch = new Stopwatch();
        $stopwatch->start(name: self::STOP_WATCH_EVENT);

        $this->createMatchingUsersTemporaryTable(lastLoginLimit: $dateLimit, eligibilityLimit: $now, dateRange: $dateRange);
        $this->createMatchingParticipantsTemporaryTable(lastContributedAtLimit: $dateLimit, eligibilityLimit: $now, dateRange: $dateRange);

        if ((bool) $input->getOption(name: 'dry-run')) {
            $userCount = (int) $this->connection->fetchOne(query: 'SELECT COUNT(*) FROM matching_users');
            $participantCount = (int) $this->connection->fetchOne(
                query: 'SELECT COUNT(*) FROM matching_participant_candidates'
            );

            $io->section(message: 'Dry run');
            $io->writeln(messages: "Users to anonymize: {$userCount}");
            $io->writeln(messages: "Participants to anonymize: {$participantCount}");
            $io->writeln(messages: 'Total people to anonymize: ' . ($userCount + $participantCount));
            $io->success(message: 'Dry run completed. No data was changed.');
            $stopwatch->stop(name: self::STOP_WATCH_EVENT);

            return Command::SUCCESS;
        }

        $this->connection->transactional(func: function () use ($dateLimit, $now, $dateRange, $io): void {
            $this->reconcileUserReminderEligibility();
            $this->createMatchingUsersTemporaryTable(lastLoginLimit: $dateLimit, eligibilityLimit: $now, dateRange: $dateRange, lockCandidates: true);

            $io->info(message: 'Start Deleting Medias');
            $this->deleteMedias();

            $io->info(message: 'Start Deleting Organization Member');
            $this->deleteOrganizationMember();

            $io->info(message: 'Start Deleting Mailing List User');
            $this->deleteMailingListUser();

            $io->info(message: 'Start Deleting User in Group');
            $this->deleteUserInGroup();

            $io->info(message: 'Start Deleting Newsletter Subscription');
            $this->deleteNewsletterSubscription();

            $io->info(message: 'Start Anonymizing Debate App Data');
            $this->deleteDebateVoteToken();
            $this->anonymizeDebateAnonymousArgument(dateLimit: $dateLimit, dateRange: $dateRange);
            $this->anonymizeDebateArgument();
            $this->anonymizeDebateVote();

            $io->info(message: 'Start Anonymizing Users');
            $this->anonymizeUser(lastLoginLimit: $dateLimit, eligibilityLimit: $now);
        });

        $this->connection->transactional(func: function () use ($dateLimit, $now, $dateRange, $io): void {
            $this->reconcileParticipantReminderEligibility();
            $this->createMatchingParticipantsTemporaryTable(lastContributedAtLimit: $dateLimit, eligibilityLimit: $now, dateRange: $dateRange, lockCandidates: true);

            $io->info(message: 'Start Deleting Participant Phone Verification Sms');
            $this->deleteParticipantPhoneVerificationSms();

            $io->info(message: 'Start Deleting Participant Mailing List User');
            $this->deleteParticipantMailingListUser();

            $io->info(message: 'Start Deleting Participant Newsletter Subscription');
            $this->deleteParticipantNewsletterSubscription();

            $io->info(message: 'Start Anonymizing Participants');
            $this->anonymizeParticipant();
        });

        $io->success(message: 'Anonymization completed');

        $event = $stopwatch->stop(name: self::STOP_WATCH_EVENT);

        $io->info(message: 'Start time: ' . $event->getStartTime());
        $io->info(message: 'End time: ' . $event->getEndTime());
        $io->info(message: 'Duration: ' . $event->getDuration());
        $io->info(message: 'Memory used: ' . $event->getMemory() / (1024 * 1024) . ' MB');

        return Command::SUCCESS;
    }

    /**
     * @param null|array{inclusiveStart: \DateTimeImmutable, exclusiveEnd: \DateTimeImmutable} $dateRange
     */
    private function createMatchingUsersTemporaryTable(
        \DatetimeInterface $lastLoginLimit,
        \DatetimeInterface $eligibilityLimit,
        ?array $dateRange = null,
        bool $lockCandidates = false,
    ): void {
        $dateRangeCondition = '';
        $parameters = [
            'lastLoginLimit' => $lastLoginLimit->format(format: 'Y-m-d H:i:s'),
            'eligibilityLimit' => $eligibilityLimit->format(format: 'Y-m-d H:i:s'),
            'reminderDays' => $this->anonymizationInactivityEmailReminderDays,
        ];

        if (null !== $dateRange) {
            $dateRangeCondition = ' AND COALESCE(u.last_login, u.created_at) >= :startAt AND COALESCE(u.last_login, u.created_at) < :endAt';
            $parameters = array_merge($parameters, $this->formatDateRangeSqlParameters(dateRange: $dateRange));
        }

        $this->connection->executeStatement(sql: 'DROP TEMPORARY TABLE IF EXISTS matching_users');
        $this->connection->executeStatement(
            sql: 'CREATE TEMPORARY TABLE matching_users (
                id VARCHAR(255) COLLATE utf8mb4_unicode_ci,
                email VARCHAR(255) COLLATE utf8mb4_unicode_ci,
                UNIQUE INDEX idx_matching_users_email (email)
            )'
        );
        $lock = $lockCandidates ? ' FOR UPDATE' : '';
        $this->connection->executeStatement(
            sql: "INSERT INTO matching_users SELECT u.id, u.email FROM fos_user u LEFT JOIN organization_member om ON u.id = om.user_id WHERE (u.roles NOT LIKE '%ADMIN%' AND u.roles NOT LIKE '%MEDIATOR%') AND om.id IS NULL AND COALESCE(u.last_login, u.created_at) < :lastLoginLimit AND u.anonymized_at IS NULL AND u.anonymization_reminder_message_id IS NULL AND (u.email IS NULL OR u.email = '' OR u.confirmation_token IS NOT NULL OR u.anonymization_reminder_email_token IS NULL OR ((u.last_login IS NULL OR u.anonymization_reminder_email_sent_at IS NULL OR u.last_login <= u.anonymization_reminder_email_sent_at) AND COALESCE(u.anonymization_eligibility_at, DATE_ADD(u.anonymization_reminder_email_sent_at, INTERVAL :reminderDays DAY)) <= :eligibilityLimit)){$dateRangeCondition}{$lock}",
            params: $parameters
        );
    }

    private function reconcileUserReminderEligibility(): void
    {
        $this->connection->executeStatement(sql: <<<'SQL'
            UPDATE fos_user
            SET anonymization_reminder_email_sent_at = NULL,
                anonymization_eligibility_at = NULL
            WHERE anonymized_at IS NULL
                AND anonymization_reminder_email_sent_at IS NOT NULL
                AND last_login > anonymization_reminder_email_sent_at
            SQL);
        $this->connection->executeStatement(sql: <<<'SQL'
            UPDATE fos_user
            SET anonymization_eligibility_at = DATE_ADD(
                anonymization_reminder_email_sent_at,
                INTERVAL :reminderDays DAY
            )
            WHERE anonymized_at IS NULL
                AND anonymization_reminder_email_sent_at IS NOT NULL
                AND anonymization_eligibility_at IS NULL
            SQL, params: ['reminderDays' => $this->anonymizationInactivityEmailReminderDays]);
    }

    /**
     * @return null|array{inclusiveStart: \DateTimeImmutable, exclusiveEnd: \DateTimeImmutable}
     */
    private function resolveDateRange(InputInterface $input): ?array
    {
        $startAtOption = $input->getOption(name: 'startAt');
        $endAtOption = $input->getOption(name: 'endAt');
        $startAt = null === $startAtOption ? null : (string) $startAtOption;
        $endAt = null === $endAtOption ? null : (string) $endAtOption;

        if ((null === $startAt) !== (null === $endAt)) {
            throw new \InvalidArgumentException(
                message: 'The --startAt and --endAt options must be used together.'
            );
        }

        if (null === $startAt) {
            return null;
        }

        $inclusiveStart = $this->parseDateOption(value: $startAt);
        $inclusiveEnd = $this->parseDateOption(value: $endAt);

        if ($inclusiveStart > $inclusiveEnd) {
            throw new \InvalidArgumentException(
                message: 'The --startAt option must be earlier than or equal to --endAt.'
            );
        }

        return [
            'inclusiveStart' => $inclusiveStart,
            'exclusiveEnd' => $inclusiveEnd->modify(modifier: '+1 day'),
        ];
    }

    private function parseDateOption(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat(format: '!Y-m-d', datetime: $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (
            false === $date
            || (false !== $errors && (0 < $errors['warning_count'] || 0 < $errors['error_count']))
            || $date->format(format: 'Y-m-d') !== $value
        ) {
            throw new \InvalidArgumentException(
                message: 'The --startAt and --endAt options must use the Y-m-d format.'
            );
        }

        return $date;
    }

    /**
     * @param array{inclusiveStart: \DateTimeImmutable, exclusiveEnd: \DateTimeImmutable} $dateRange
     *
     * @return array{startAt: string, endAt: string}
     */
    private function formatDateRangeSqlParameters(array $dateRange): array
    {
        return [
            'startAt' => $dateRange['inclusiveStart']->format(format: 'Y-m-d H:i:s'),
            'endAt' => $dateRange['exclusiveEnd']->format(format: 'Y-m-d H:i:s'),
        ];
    }

    /**
     * @param null|array{inclusiveStart: \DateTimeImmutable, exclusiveEnd: \DateTimeImmutable} $dateRange
     */
    private function createMatchingParticipantsTemporaryTable(
        \DatetimeInterface $lastContributedAtLimit,
        \DatetimeInterface $eligibilityLimit,
        ?array $dateRange = null,
        bool $lockCandidates = false
    ): void {
        $dateRangeCondition = '';
        $parameters = [
            'lastContributedAtLimit' => $lastContributedAtLimit->format(format: 'Y-m-d H:i:s'),
            'eligibilityLimit' => $eligibilityLimit->format(format: 'Y-m-d H:i:s'),
            'reminderDays' => $this->anonymizationInactivityEmailReminderDays,
        ];

        if (null !== $dateRange) {
            $dateRangeCondition = ' AND COALESCE(p.last_contributed_at, p.created_at) >= :startAt AND COALESCE(p.last_contributed_at, p.created_at) < :endAt';
            $parameters = array_merge($parameters, $this->formatDateRangeSqlParameters(dateRange: $dateRange));
        }

        $table = $lockCandidates ? 'matching_participants' : 'matching_participant_candidates';
        $this->connection->executeStatement(sql: "DROP TEMPORARY TABLE IF EXISTS {$table}");
        $this->connection->executeStatement(
            sql: "CREATE TEMPORARY TABLE {$table} (
                id CHAR(36) COLLATE utf8mb4_unicode_ci PRIMARY KEY,
                email VARCHAR(255) COLLATE utf8mb4_unicode_ci,
                INDEX idx_matching_participants_email (email)
            )"
        );
        // Lock only previously selected participants and read their current state.
        $source = $lockCandidates
            ? 'matching_participant_candidates c STRAIGHT_JOIN participant p ON p.id = c.id'
            : 'participant p';
        $sql = <<<SQL
            INSERT INTO {$table}
            SELECT p.id, p.email FROM {$source}
            WHERE COALESCE(p.last_contributed_at, p.created_at) < :lastContributedAtLimit
                AND p.anonymized_at IS NULL
                AND (
                    p.last_contributed_at IS NULL
                    OR (
                        p.anonymization_eligibility_at <= :eligibilityLimit
                        AND (
                            p.anonymization_reminder_email_sent_at IS NULL
                            OR p.last_contributed_at <= p.anonymization_reminder_email_sent_at
                            OR p.email IS NULL
                            OR p.email = ''
                            OR p.confirmation_token IS NOT NULL
                            OR p.anonymization_reminder_email_token IS NULL
                        )
                    )
                    OR (
                        p.anonymization_eligibility_at IS NULL
                        AND p.anonymization_reminder_email_sent_at IS NOT NULL
                        AND p.last_contributed_at <= p.anonymization_reminder_email_sent_at
                        AND DATE_ADD(p.anonymization_reminder_email_sent_at, INTERVAL :reminderDays DAY) <= :eligibilityLimit
                    )
                    OR (
                        p.anonymization_reminder_email_sent_at IS NULL
                        AND (
                            p.anonymization_reminder_message_id = ''
                            OR (
                                p.anonymization_reminder_message_id IS NULL
                                AND (
                                    p.email IS NULL
                                    OR p.email = ''
                                    OR p.confirmation_token IS NOT NULL
                                    OR p.anonymization_reminder_email_token IS NULL
                                )
                            )
                        )
                    )
                )
            SQL;
        $lock = $lockCandidates ? ' FOR UPDATE' : '';
        $this->connection->executeStatement(sql: $sql . $dateRangeCondition . $lock, params: $parameters);
    }

    private function reconcileParticipantReminderEligibility(): void
    {
        $this->connection->executeStatement(sql: <<<'SQL'
            UPDATE participant
            SET anonymization_reminder_email_sent_at = NULL,
                anonymization_eligibility_at = NULL,
                anonymization_reminder_message_id = NULL
            WHERE anonymized_at IS NULL
                AND anonymization_reminder_email_sent_at IS NOT NULL
                AND last_contributed_at > anonymization_reminder_email_sent_at
            SQL);
        $this->connection->executeStatement(sql: <<<'SQL'
            UPDATE participant
            SET anonymization_eligibility_at = DATE_ADD(
                anonymization_reminder_email_sent_at,
                INTERVAL :reminderDays DAY
            )
            WHERE anonymized_at IS NULL
                AND anonymization_eligibility_at IS NULL
                AND anonymization_reminder_email_sent_at IS NOT NULL
                AND (last_contributed_at IS NULL OR last_contributed_at <= anonymization_reminder_email_sent_at)
            SQL, params: ['reminderDays' => $this->anonymizationInactivityEmailReminderDays]);
    }

    private function deleteMedias(): void
    {
        $sql = 'UPDATE fos_user u
                JOIN matching_users mu ON u.id = mu.id
                SET u.media_id = null';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteNewsletterSubscription(): void
    {
        $sql = 'DELETE ns FROM newsletter_subscription ns JOIN matching_users mu ON mu.email = ns.email';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteUserInGroup(): void
    {
        $sql = 'DELETE uig FROM user_in_group uig JOIN matching_users mu ON mu.id = uig.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteOrganizationMember(): void
    {
        $sql = 'DELETE om FROM organization_member om JOIN matching_users mu ON mu.id = om.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteMailingListUser(): void
    {
        $sql = 'DELETE mlu FROM mailing_list_user mlu  JOIN matching_users mu ON mu.id = mlu.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteParticipantPhoneVerificationSms(): void
    {
        $sql = 'DELETE ppvs FROM participant_phone_verification_sms ppvs JOIN matching_participants mp ON mp.id = ppvs.participant_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteParticipantMailingListUser(): void
    {
        $sql = 'DELETE mlu FROM mailing_list_user mlu JOIN matching_participants mp ON mp.id = mlu.participant_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteParticipantNewsletterSubscription(): void
    {
        $sql = 'DELETE ns FROM newsletter_subscription ns JOIN matching_participants mp ON mp.email = ns.email';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteDebateVoteToken(): void
    {
        $sql = 'DELETE dvt FROM debate_vote_token dvt JOIN matching_users mu ON mu.id = dvt.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function anonymizeDebateArgument(): void
    {
        $sql = 'UPDATE debate_argument da JOIN matching_users mu ON mu.id = da.author_id SET da.ip_address = NULL, da.navigator = NULL';
        $this->connection->executeStatement(sql: $sql);
    }

    /**
     * @param null|array{inclusiveStart: \DateTimeImmutable, exclusiveEnd: \DateTimeImmutable} $dateRange
     */
    private function anonymizeDebateAnonymousArgument(
        \DatetimeInterface $dateLimit,
        ?array $dateRange = null
    ): void {
        $dateRangeCondition = '';
        $parameters = ['dateLimit' => $dateLimit->format(format: 'Y-m-d H:i:s')];

        if (null !== $dateRange) {
            $dateRangeCondition = ' AND daa.created_at >= :startAt AND daa.created_at < :endAt';
            $parameters = array_merge($parameters, $this->formatDateRangeSqlParameters(dateRange: $dateRange));
        }

        $sql = <<<'SQL'
            UPDATE debate_anonymous_argument daa
            SET
                daa.email = '',
                daa.username = 'global.user.anonymized',
                daa.ip_address = NULL,
                daa.navigator = NULL,
                daa.consent_internal_communication = FALSE
            WHERE daa.created_at < :dateLimit
            SQL;
        $this->connection->executeStatement(sql: $sql . $dateRangeCondition, params: $parameters);
    }

    private function anonymizeDebateVote(): void
    {
        $sql = "UPDATE votes v
                JOIN matching_users mu ON mu.id = v.voter_id
                SET v.ip_address = NULL, v.navigator = NULL
                WHERE v.voteType IN ('debate', 'debateArgument', 'debateAnonymousArgument')";
        $this->connection->executeStatement(sql: $sql);
    }

    private function anonymizeUser(\DatetimeInterface $lastLoginLimit, \DatetimeInterface $eligibilityLimit): void
    {
        $sql = <<<'SQL'
                        UPDATE fos_user u
                        JOIN matching_users mu ON mu.id = u.id
                        SET
                            u.email = NULL,
                            u.email_canonical = NULL,
                            u.username = 'global.user.anonymized',
                            u.deleted_account_at = NOW(),
                            u.password = NULL,
                            u.last_login = NULL,
                            u.media_id = NULL,
                            u.facebook_id = NULL,
                            u.facebook_url = NULL,
                            u.facebook_access_token = NULL,
                            u.cas_id = NULL,
                            u.twitter_id = NULL,
                            u.twitter_url = NULL,
                            u.twitter_access_token = NULL,
                            u.openid_id = NULL,
                            u.openid_access_token = NULL,
                            u.france_connect_id = NULL,
                            u.france_connect_data = NULL,
                            u.france_connect_access_token = NULL,
                            u.address = NULL,
                            u.address2 = NULL,
                            u.zip_code = NULL,
                            u.neighborhood = NULL,
                            u.phone = NULL,
                            u.city = NULL,
                            u.biography = NULL,
                            u.date_of_birth = NULL,
                            u.firstname = NULL,
                            u.usage_firstname = NULL,
                            u.usage_lastname = NULL,
                            u.lastname = NULL,
                            u.website = NULL,
                            u.gender = NULL,
                            u.locale = NULL,
                            u.locked = TRUE,
                            u.openid_sessions_id = null,
                            u.consent_external_communication = FALSE,
                            u.consent_internal_communication = FALSE,
                            u.email_confirmation_sent_at = NULL,
                            u.birth_place = NULL,
                            u.username_canonical = 'global.user.anonymized',
                            u.slug = CONCAT('utilisateursupprime-', UUID()),
                            u.updated_at = NOW(),
                            u.anonymized_at = NOW()
                        WHERE u.anonymized_at IS NULL
                            AND u.anonymization_reminder_message_id IS NULL
                            AND COALESCE(u.last_login, u.created_at) < :lastLoginLimit
                            AND (
                                u.email IS NULL
                                OR u.email = ''
                                OR u.confirmation_token IS NOT NULL
                                OR u.anonymization_reminder_email_token IS NULL
                                OR u.anonymization_eligibility_at <= :eligibilityLimit
                            )
            SQL;

        $this->connection->executeStatement(sql: $sql, params: [
            'lastLoginLimit' => $lastLoginLimit->format(format: 'Y-m-d H:i:s'),
            'eligibilityLimit' => $eligibilityLimit->format(format: 'Y-m-d H:i:s'),
        ]);
    }

    private function anonymizeParticipant(): void
    {
        $sql = <<<'SQL'
                        UPDATE participant p
                        JOIN matching_participants mp ON mp.id = p.id
                        SET
                            p.email = NULL,
                            p.lastname = NULL,
                            p.firstname = NULL,
                            p.usage_firstname = NULL,
                            p.usage_lastname = NULL,
                            p.phone = NULL,
                            p.postal_address = NULL,
                            p.zip_code = NULL,
                            p.date_of_birth = NULL,
                            p.username = 'global.user.anonymized',
                            p.phone_confirmed = FALSE,
                            p.email_confirmation_sent_at = NULL,
                            p.new_email_to_confirm = NULL,
                            p.new_email_confirmation_token = NULL,
                            p.confirmation_token = NULL,
                            p.locale = NULL,
                            p.consent_sms_communication = FALSE,
                            p.consent_internal_communication = FALSE,
                            p.consent_privacy_policy = FALSE,
                            p.last_contributed_at = NULL,
                            p.anonymization_eligibility_at = NULL,
                            p.anonymization_reminder_message_id = NULL,
                            p.user_identification_code = NULL,
                            p.updated_at = NOW(),
                            p.anonymized_at = NOW()
            SQL;

        $this->connection->executeStatement(sql: $sql);
    }
}
