<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Toggle\Manager;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(
    name: 'capco:anonymize:all',
    description: 'Bulk anonymize all users and participants with interactive confirmation and dry-run support (SQL batch)'
)]
class AnonymizeAllCommand extends Command
{
    use LockableTrait;

    private const DEFAULT_BATCH_SIZE = 1000;
    private const MAX_RECORDS = 1_000_000;
    private const STOP_WATCH_EVENT = 'ANONYMIZE_ALL';
    private const PERSONAL_DATA_QUESTION_KEYWORDS = [
        'nom',
        'nom de famille',
        'prenom',
        'prénom',
        'prénom(s)',
        'telephone',
        'téléphone',
        'tel',
        'numéro de tel',
        'numéro de téléphone',
        'date de naissance',
        'naissance',
        'adresse',
        'adresse postale',
        'adresse email',
        'adresse e-mail',
        'ton 06',
        'email',
        'e-mail',
        'courriel',
        'mail',
        'contact',
    ];

    private readonly Connection $connection;

    /** @var null|resource */
    private $successLogHandle;

    /** @var null|resource */
    private $errorLogHandle;
    private ?string $successLogPath = null;
    private ?string $errorLogPath = null;

    /** @var string[] */
    private array $successLogBuffer = [];

    /** @var string[] */
    private array $errorLogBuffer = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Manager $toggleManager,
        private readonly LoggerInterface $logger,
        private readonly ParameterBagInterface $parameterBag,
    ) {
        parent::__construct();
        $this->connection = $this->em->getConnection();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                name: 'dry-run',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'Preview anonymization without executing'
            )
            ->addOption(
                name: 'include-admins',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'Include admin and super-admin users in anonymization'
            )
            ->addOption(
                name: 'batch-size',
                shortcut: null,
                mode: InputOption::VALUE_REQUIRED,
                description: 'Number of records to process per batch',
                default: self::DEFAULT_BATCH_SIZE
            )
            ->addOption(
                name: 'force',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'Skip confirmation prompt (dangerous)'
            )
            ->addOption(
                name: 'force-reanonymize',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'Re-anonymize records that were already anonymized'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);

        if (!$this->toggleManager->isActive(name: Manager::user_anonymization_automated)) {
            $io->warning(message: Manager::user_anonymization_automated . ' feature must be enabled');

            return Command::FAILURE;
        }

        if (!$this->lock()) {
            $io->warning(message: 'The command is already running in another process.');

            return Command::SUCCESS;
        }

        try {
            $isDryRun = $input->getOption(name: 'dry-run');
            $includeAdmins = $input->getOption(name: 'include-admins');
            $batchSize = max(1, (int) $input->getOption(name: 'batch-size'));
            $isForce = $input->getOption(name: 'force');
            $forceReanonymize = $input->getOption(name: 'force-reanonymize');

            $usersCount = $this->countUsersForAnonymization(includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize);
            $participantsCount = $this->countParticipantsForAnonymization(forceReanonymize: $forceReanonymize);
            $usersResponsesCount = $this->countPersonalDataResponsesForUsers(includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize);
            $participantsResponsesCount = $this->countPersonalDataResponsesForParticipants(forceReanonymize: $forceReanonymize);
            $totalCount = $usersCount + $participantsCount;

            if (0 === $totalCount) {
                $io->success(message: 'No users or participants to anonymize.');

                return Command::SUCCESS;
            }

            $this->displayPreview(
                io: $io,
                usersCount: $usersCount,
                participantsCount: $participantsCount,
                usersResponsesCount: $usersResponsesCount,
                participantsResponsesCount: $participantsResponsesCount,
                includeAdmins: $includeAdmins,
                forceReanonymize: $forceReanonymize
            );

            if ($isDryRun) {
                $io->success(message: 'Dry-run complete. Run without --dry-run to execute.');

                return Command::SUCCESS;
            }

            if (!$isForce && !$this->confirmExecution(io: $io, usersCount: $usersCount, participantsCount: $participantsCount)) {
                $io->info(message: 'Operation aborted.');

                return Command::SUCCESS;
            }

            return $this->executeAnonymization(io: $io, includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize, batchSize: $batchSize, usersCount: $usersCount, participantsCount: $participantsCount);
        } finally {
            $this->release();
        }
    }

    private function countUsersForAnonymization(bool $includeAdmins, bool $forceReanonymize): int
    {
        $sql = 'SELECT COUNT(*) FROM fos_user WHERE 1=1';

        if (!$forceReanonymize) {
            $sql .= ' AND anonymized_at IS NULL';
        }

        if (!$includeAdmins) {
            $sql .= " AND roles NOT LIKE '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%'";
        }

        return (int) $this->connection->fetchOne(query: $sql);
    }

    private function countParticipantsForAnonymization(bool $forceReanonymize): int
    {
        $sql = 'SELECT COUNT(*) FROM participant WHERE 1=1';

        if (!$forceReanonymize) {
            $sql .= ' AND anonymized_at IS NULL';
        }

        return (int) $this->connection->fetchOne(query: $sql);
    }

    private function countPersonalDataResponsesForUsers(bool $includeAdmins, bool $forceReanonymize): int
    {
        $condition = $this->buildPersonalDataQuestionTitleSqlCondition();
        $params = $this->buildPersonalDataQuestionTitleSqlParameters();
        $sql = <<<SQL
            SELECT COUNT(*)
            FROM response r
            JOIN reply rp ON rp.id = r.reply_id
            JOIN question q ON q.id = r.question_id
            JOIN fos_user u ON u.id = rp.author_id
            WHERE r.response_type = 'value'
            AND {$condition}
            SQL;

        if (!$forceReanonymize) {
            $sql .= ' AND u.anonymized_at IS NULL';
        }

        if (!$includeAdmins) {
            $sql .= " AND u.roles NOT LIKE '%ROLE_ADMIN%' AND u.roles NOT LIKE '%ROLE_SUPER_ADMIN%'";
        }

        return (int) $this->connection->fetchOne(query: $sql, params: $params);
    }

    private function countPersonalDataResponsesForParticipants(bool $forceReanonymize): int
    {
        $condition = $this->buildPersonalDataQuestionTitleSqlCondition();
        $params = $this->buildPersonalDataQuestionTitleSqlParameters();
        $sql = <<<SQL
            SELECT COUNT(*)
            FROM response r
            JOIN reply rp ON rp.id = r.reply_id
            JOIN question q ON q.id = r.question_id
            JOIN participant p ON p.id = rp.participant_id
            WHERE r.response_type = 'value'
            AND {$condition}
            SQL;

        if (!$forceReanonymize) {
            $sql .= ' AND p.anonymized_at IS NULL';
        }

        return (int) $this->connection->fetchOne(query: $sql, params: $params);
    }

    private function buildPersonalDataQuestionTitleSqlCondition(): string
    {
        $conditions = [];
        foreach (self::PERSONAL_DATA_QUESTION_KEYWORDS as $index => $keyword) {
            $conditions[] = sprintf('LOWER(q.title) LIKE :keyword_%d', $index);
        }

        return '(' . implode(separator: ' OR ', array: $conditions) . ')';
    }

    /**
     * @return array<string, string>
     */
    private function buildPersonalDataQuestionTitleSqlParameters(): array
    {
        $params = [];
        foreach (self::PERSONAL_DATA_QUESTION_KEYWORDS as $index => $keyword) {
            $params[sprintf('keyword_%d', $index)] = '%' . mb_strtolower(string: $keyword, encoding: 'UTF-8') . '%';
        }

        return $params;
    }

    private function displayPreview(
        SymfonyStyle $io,
        int $usersCount,
        int $participantsCount,
        int $usersResponsesCount,
        int $participantsResponsesCount,
        bool $includeAdmins,
        bool $forceReanonymize
    ): void {
        $io->title(message: 'DRY-RUN PREVIEW');
        $io->table(
            headers: ['Metric', 'Value'],
            rows: [
                ['Users to anonymize', number_format(num: $usersCount)],
                ['Participants to anonymize', number_format(num: $participantsCount)],
                ['Responses to anonymize (users)', number_format(num: $usersResponsesCount)],
                ['Responses to anonymize (participants)', number_format(num: $participantsResponsesCount)],
                ['Total', number_format(num: $usersCount + $participantsCount)],
                ['Admins included', $includeAdmins ? 'Yes' : 'No (use --include-admins to include)'],
                ['Re-anonymize already anonymized', $forceReanonymize ? 'Yes' : 'No (use --force-reanonymize to include)'],
            ]
        );

        $io->note(message: [
            'All personal data will be permanently removed.',
            'User accounts will be locked.',
            'Contributions and events will NOT be modified.',
        ]);
    }

    private function confirmExecution(SymfonyStyle $io, int $usersCount, int $participantsCount): bool
    {
        $io->warning(message: [
            'This operation is IRREVERSIBLE!',
            sprintf('You are about to anonymize %s users and %s participants.', number_format(num: $usersCount), number_format(num: $participantsCount)),
            'All their personal data will be permanently removed.',
        ]);

        $io->note(message: 'RECOMMENDED: Create a database backup before proceeding.');

        $confirmation = $io->ask(
            question: 'Type "ANONYMIZE ALL" to confirm (or anything else to abort)'
        );

        return 'ANONYMIZE ALL' === $confirmation;
    }

    private function executeAnonymization(
        SymfonyStyle $io,
        bool $includeAdmins,
        bool $forceReanonymize,
        int $batchSize,
        int $usersCount,
        int $participantsCount
    ): int {
        $stopwatch = new Stopwatch();
        $stopwatch->start(name: self::STOP_WATCH_EVENT);

        $this->initLogFiles();

        $this->logger->info(message: 'Starting bulk anonymization (SQL batch)', context: [
            'includeAdmins' => $includeAdmins,
            'batchSize' => $batchSize,
            'totalUsers' => $usersCount,
            'totalParticipants' => $participantsCount,
        ]);

        $this->logSuccess(message: sprintf(
            'Starting anonymization - Users: %d, Participants: %d, Include admins: %s, Batch size: %d',
            $usersCount,
            $participantsCount,
            $includeAdmins ? 'yes' : 'no',
            $batchSize
        ));

        $totalProcessed = 0;
        $totalFailed = 0;

        // Anonymize users
        if ($usersCount > 0) {
            $io->section(message: 'Anonymizing Users');
            $result = $this->anonymizeUsersInBatches(io: $io, includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize, batchSize: $batchSize, totalCount: $usersCount);
            $totalProcessed += $result['processed'];
            $totalFailed += $result['failed'];

            if ($result['failed'] > 0) {
                $io->error(message: 'User anonymization stopped due to errors. Skipping participants.');

                return $this->finishExecution(io: $io, stopwatch: $stopwatch, totalProcessed: $totalProcessed, totalFailed: $totalFailed, includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize);
            }
        }

        // Anonymize participants
        if ($participantsCount > 0) {
            $io->section(message: 'Anonymizing Participants');
            $result = $this->anonymizeParticipantsInBatches(io: $io, forceReanonymize: $forceReanonymize, batchSize: $batchSize, totalCount: $participantsCount);
            $totalProcessed += $result['processed'];
            $totalFailed += $result['failed'];
        }

        return $this->finishExecution(io: $io, stopwatch: $stopwatch, totalProcessed: $totalProcessed, totalFailed: $totalFailed, includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize);
    }

    /**
     * @return array{processed: int, failed: int}
     */
    private function anonymizeUsersInBatches(SymfonyStyle $io, bool $includeAdmins, bool $forceReanonymize, int $batchSize, int $totalCount): array
    {
        $progressBar = $io->createProgressBar(max: $totalCount);
        $progressBar->setFormat(format: ' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s%');
        $progressBar->start();

        $processed = 0;
        $failed = 0;
        $offset = 0;

        $this->initUsersBatchTemporaryTable();

        while ($offset < self::MAX_RECORDS) {
            try {
                $this->fillUsersBatchTemporaryTable(includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize, batchSize: $batchSize, offset: $offset);

                $batchIds = $this->getUsersBatchIds();
                $batchCount = \count(value: $batchIds);

                if (0 === $batchCount) {
                    break;
                }

                $this->processUsersBatch();

                foreach ($batchIds as $id) {
                    $this->logSuccess(message: sprintf('OK | User ID: %s', $id));
                }

                $processed += $batchCount;
                $offset += $batchCount;

                $this->flushLogBuffers();
                $progressBar->advance(step: $batchCount);
            } catch (\Exception $e) {
                $this->logger->error(message: 'Users batch failed', context: ['error' => $e->getMessage(), 'offset' => $offset]);
                $this->logError(message: sprintf('USERS BATCH FAILED at offset %d | Error: %s', $offset, $e->getMessage()));
                $failed += $batchSize;
                $this->flushLogBuffers();

                break;
            }
        }

        $progressBar->finish();
        $io->newLine();

        return ['processed' => $processed, 'failed' => $failed];
    }

    /**
     * @return array{processed: int, failed: int}
     */
    private function anonymizeParticipantsInBatches(SymfonyStyle $io, bool $forceReanonymize, int $batchSize, int $totalCount): array
    {
        $progressBar = $io->createProgressBar(max: $totalCount);
        $progressBar->setFormat(format: ' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s%');
        $progressBar->start();

        $processed = 0;
        $failed = 0;
        $offset = 0;

        $this->initParticipantsBatchTemporaryTable();

        while ($offset < self::MAX_RECORDS) {
            try {
                $this->fillParticipantsBatchTemporaryTable(forceReanonymize: $forceReanonymize, batchSize: $batchSize, offset: $offset);

                $batchIds = $this->getParticipantsBatchIds();
                $batchCount = \count(value: $batchIds);

                if (0 === $batchCount) {
                    break;
                }

                $this->processParticipantsBatch();

                foreach ($batchIds as $id) {
                    $this->logSuccess(message: sprintf('OK | Participant ID: %s', $id));
                }

                $processed += $batchCount;
                $offset += $batchCount;

                $this->flushLogBuffers();
                $progressBar->advance(step: $batchCount);
            } catch (\Exception $e) {
                $this->logger->error(message: 'Participants batch failed', context: ['error' => $e->getMessage(), 'offset' => $offset]);
                $this->logError(message: sprintf('PARTICIPANTS BATCH FAILED at offset %d | Error: %s', $offset, $e->getMessage()));
                $failed += $batchSize;
                $this->flushLogBuffers();

                break;
            }
        }

        $progressBar->finish();
        $io->newLine();

        return ['processed' => $processed, 'failed' => $failed];
    }

    private function finishExecution(SymfonyStyle $io, Stopwatch $stopwatch, int $totalProcessed, int $totalFailed, bool $includeAdmins, bool $forceReanonymize): int
    {
        $event = $stopwatch->stop(name: self::STOP_WATCH_EVENT);

        $this->logger->info(message: 'Bulk anonymization completed', context: [
            'totalProcessed' => $totalProcessed,
            'totalFailed' => $totalFailed,
            'duration' => $event->getDuration(),
        ]);

        $this->logSuccess(message: sprintf(
            'Completed - Processed: %d, Failed: %d, Duration: %.2f seconds',
            $totalProcessed,
            $totalFailed,
            $event->getDuration() / 1000
        ));

        $this->closeLogFiles();

        $io->newLine(count: 2);
        $io->title(message: 'ANONYMIZATION COMPLETE');
        $io->table(
            headers: ['Metric', 'Value'],
            rows: [
                ['Total processed', number_format(num: $totalProcessed)],
                ['Failed', number_format(num: $totalFailed)],
                ['Duration', sprintf('%.2f seconds', $event->getDuration() / 1000)],
                ['Memory used', sprintf('%.2f MB', $event->getMemory() / (1024 * 1024))],
            ]
        );

        $io->section(message: 'Log Files');
        $io->listing(elements: [
            sprintf('Success log: %s', $this->successLogPath),
            sprintf('Error log: %s', $this->errorLogPath),
        ]);

        if ($totalFailed > 0) {
            $remainingUsers = $this->countUsersForAnonymization(includeAdmins: $includeAdmins, forceReanonymize: $forceReanonymize);
            $remainingParticipants = $this->countParticipantsForAnonymization(forceReanonymize: $forceReanonymize);
            $io->error(message: [
                sprintf('Anonymization stopped due to errors. %d records failed.', $totalFailed),
                sprintf('Remaining: %d users, %d participants', $remainingUsers, $remainingParticipants),
                'Check error log for details, then re-run the command to continue.',
            ]);

            return Command::FAILURE;
        }

        $io->success(message: 'Bulk anonymization completed successfully.');

        return Command::SUCCESS;
    }

    // ========== Users batch methods ==========

    private function initUsersBatchTemporaryTable(): void
    {
        $this->connection->executeStatement(sql: 'DROP TEMPORARY TABLE IF EXISTS matching_users_batch');
        $this->connection->executeStatement(
            sql: 'CREATE TEMPORARY TABLE matching_users_batch (id VARCHAR(255) COLLATE utf8mb4_unicode_ci, email VARCHAR(255) COLLATE utf8mb4_unicode_ci)'
        );
        $this->connection->executeStatement(sql: 'CREATE UNIQUE INDEX idx_matching_users_batch_id ON matching_users_batch(id)');
        $this->connection->executeStatement(sql: 'CREATE INDEX idx_matching_users_batch_email ON matching_users_batch(email)');
    }

    private function fillUsersBatchTemporaryTable(bool $includeAdmins, bool $forceReanonymize, int $batchSize, int $offset): void
    {
        $this->connection->executeStatement(sql: 'TRUNCATE TABLE matching_users_batch');

        $sql = 'INSERT INTO matching_users_batch SELECT u.id, u.email FROM fos_user u WHERE 1=1';

        if (!$forceReanonymize) {
            $sql .= ' AND u.anonymized_at IS NULL';
        }

        if (!$includeAdmins) {
            $sql .= " AND u.roles NOT LIKE '%ROLE_ADMIN%' AND u.roles NOT LIKE '%ROLE_SUPER_ADMIN%'";
        }

        $sql .= sprintf(' ORDER BY u.id LIMIT %d OFFSET %d', $batchSize, $offset);

        $this->connection->executeStatement(sql: $sql);
    }

    /**
     * @return string[]
     */
    private function getUsersBatchIds(): array
    {
        return $this->connection->fetchFirstColumn(query: 'SELECT id FROM matching_users_batch');
    }

    private function processUsersBatch(): void
    {
        $this->deleteNewsletterSubscriptions();
        $this->deleteUserGroups();
        $this->deleteMailingListUsersForUsers();
        $this->deleteOrganizationMembers();
        $this->detachUserMedias();
        $anonymizedResponses = $this->anonymizePersonalDataResponsesForUsersBatch();
        $this->logSuccess(message: sprintf('OK | Responses anonymized (users batch): %d', $anonymizedResponses));
        $this->anonymizeUsers();
    }

    private function deleteNewsletterSubscriptions(): void
    {
        $sql = 'DELETE ns FROM newsletter_subscription ns JOIN matching_users_batch mu ON mu.email = ns.email';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteUserGroups(): void
    {
        $sql = 'DELETE uig FROM user_in_group uig JOIN matching_users_batch mu ON mu.id = uig.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteMailingListUsersForUsers(): void
    {
        $sql = 'DELETE mlu FROM mailing_list_user mlu JOIN matching_users_batch mu ON mu.id = mlu.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteOrganizationMembers(): void
    {
        $sql = 'DELETE om FROM organization_member om JOIN matching_users_batch mu ON mu.id = om.user_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function detachUserMedias(): void
    {
        $sql = 'UPDATE fos_user u JOIN matching_users_batch mu ON u.id = mu.id SET u.media_id = NULL';
        $this->connection->executeStatement(sql: $sql);
    }

    private function anonymizePersonalDataResponsesForUsersBatch(): int
    {
        $condition = $this->buildPersonalDataQuestionTitleSqlCondition();
        $params = $this->buildPersonalDataQuestionTitleSqlParameters();
        $sql = <<<SQL
            UPDATE response r
            JOIN reply rp ON rp.id = r.reply_id
            JOIN matching_users_batch mu ON mu.id = rp.author_id
            JOIN question q ON q.id = r.question_id
            SET r.value = NULL
            WHERE r.response_type = 'value'
            AND {$condition}
            SQL;

        return (int) $this->connection->executeStatement(sql: $sql, params: $params);
    }

    private function anonymizeUsers(): void
    {
        $sql = <<<'SQL'
            UPDATE fos_user u
            JOIN matching_users_batch mu ON mu.id = u.id
            SET
                u.email = NULL,
                u.email_canonical = NULL,
                u.username = 'global.user.anonymized',
                u.deleted_account_at = NOW(),
                u.password = NULL,
                u.last_login = NULL,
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
                u.openid_sessions_id = NULL,
                u.consent_external_communication = FALSE,
                u.consent_internal_communication = FALSE,
                u.email_confirmation_sent_at = NULL,
                u.birth_place = NULL,
                u.username_canonical = 'global.user.anonymized',
                u.slug = CONCAT('utilisateursupprime-', UUID()),
                u.updated_at = NOW(),
                u.anonymized_at = NOW()
            SQL;

        $this->connection->executeStatement(sql: $sql);
    }

    // ========== Participants batch methods ==========

    private function initParticipantsBatchTemporaryTable(): void
    {
        $this->connection->executeStatement(sql: 'DROP TEMPORARY TABLE IF EXISTS matching_participants_batch');
        $this->connection->executeStatement(
            sql: 'CREATE TEMPORARY TABLE matching_participants_batch (id VARCHAR(255) COLLATE utf8mb4_unicode_ci, email VARCHAR(255) COLLATE utf8mb4_unicode_ci)'
        );
        $this->connection->executeStatement(sql: 'CREATE UNIQUE INDEX idx_matching_participants_batch_id ON matching_participants_batch(id)');
        $this->connection->executeStatement(sql: 'CREATE INDEX idx_matching_participants_batch_email ON matching_participants_batch(email)');
    }

    private function fillParticipantsBatchTemporaryTable(bool $forceReanonymize, int $batchSize, int $offset): void
    {
        $this->connection->executeStatement(sql: 'TRUNCATE TABLE matching_participants_batch');

        $sql = 'INSERT INTO matching_participants_batch SELECT p.id, p.email FROM participant p WHERE 1=1';

        if (!$forceReanonymize) {
            $sql .= ' AND p.anonymized_at IS NULL';
        }

        $sql .= sprintf(' ORDER BY p.id LIMIT %d OFFSET %d', $batchSize, $offset);

        $this->connection->executeStatement(sql: $sql);
    }

    /**
     * @return string[]
     */
    private function getParticipantsBatchIds(): array
    {
        return $this->connection->fetchFirstColumn(query: 'SELECT id FROM matching_participants_batch');
    }

    private function processParticipantsBatch(): void
    {
        $this->deletePhoneVerificationSms();
        $this->deleteEmailingCampaignUsers();
        $this->deleteMailingListUsersForParticipants();
        $this->detachUserIdentificationCodes();
        $anonymizedResponses = $this->anonymizePersonalDataResponsesForParticipantsBatch();
        $this->logSuccess(message: sprintf('OK | Responses anonymized (participants batch): %d', $anonymizedResponses));
        $this->anonymizeParticipants();
    }

    private function deletePhoneVerificationSms(): void
    {
        $sql = 'DELETE pvs FROM participant_phone_verification_sms pvs JOIN matching_participants_batch mp ON mp.id = pvs.participant_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteEmailingCampaignUsers(): void
    {
        $sql = 'DELETE ecu FROM emailing_campaign_user ecu JOIN matching_participants_batch mp ON mp.id = ecu.participant_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function deleteMailingListUsersForParticipants(): void
    {
        $sql = 'DELETE mlu FROM mailing_list_user mlu JOIN matching_participants_batch mp ON mp.id = mlu.participant_id';
        $this->connection->executeStatement(sql: $sql);
    }

    private function detachUserIdentificationCodes(): void
    {
        $sql = 'UPDATE participant p JOIN matching_participants_batch mp ON p.id = mp.id SET p.user_identification_code = NULL';
        $this->connection->executeStatement(sql: $sql);
    }

    private function anonymizePersonalDataResponsesForParticipantsBatch(): int
    {
        $condition = $this->buildPersonalDataQuestionTitleSqlCondition();
        $params = $this->buildPersonalDataQuestionTitleSqlParameters();
        $sql = <<<SQL
            UPDATE response r
            JOIN reply rp ON rp.id = r.reply_id
            JOIN matching_participants_batch mp ON mp.id = rp.participant_id
            JOIN question q ON q.id = r.question_id
            SET r.value = NULL
            WHERE r.response_type = 'value'
            AND {$condition}
            SQL;

        return (int) $this->connection->executeStatement(sql: $sql, params: $params);
    }

    private function anonymizeParticipants(): void
    {
        $sql = <<<'SQL'
            UPDATE participant p
            JOIN matching_participants_batch mp ON mp.id = p.id
            SET
                p.email = NULL,
                p.email_confirmation_sent_at = NULL,
                p.new_email_to_confirm = NULL,
                p.new_email_confirmation_token = NULL,
                p.confirmation_token = NULL,
                p.anonymization_reminder_message_id = NULL,
                p.token = CONCAT('anonymized-', UUID()),
                p.username = 'global.user.anonymized',
                p.lastname = NULL,
                p.firstname = NULL,
                p.usage_firstname = NULL,
                p.usage_lastname = NULL,
                p.phone = NULL,
                p.date_of_birth = NULL,
                p.phone_confirmed = FALSE,
                p.locale = NULL,
                p.postal_address = NULL,
                p.zip_code = NULL,
                p.consent_sms_communication = FALSE,
                p.consent_internal_communication = FALSE,
                p.consent_privacy_policy = FALSE,
                p.updated_at = NOW(),
                p.anonymized_at = NOW()
            SQL;

        $this->connection->executeStatement(sql: $sql);
    }

    // ========== Logging methods ==========

    private function initLogFiles(): void
    {
        /** @var string $logDir */
        $logDir = $this->parameterBag->get(name: 'kernel.logs_dir');
        $timestamp = (new \DateTime())->format(format: 'Ymd_His');

        $this->successLogPath = sprintf('%s/anonymize_all_%s_success.log', $logDir, $timestamp);
        $this->errorLogPath = sprintf('%s/anonymize_all_%s_errors.log', $logDir, $timestamp);

        $successHandle = fopen(filename: $this->successLogPath, mode: 'w');
        $errorHandle = fopen(filename: $this->errorLogPath, mode: 'w');

        if (false === $successHandle || false === $errorHandle) {
            throw new \RuntimeException(message: 'Failed to create log files');
        }

        $this->successLogHandle = $successHandle;
        $this->errorLogHandle = $errorHandle;

        $header = sprintf("Anonymization started at %s\n%s\n\n", date(format: 'Y-m-d H:i:s'), str_repeat(string: '=', times: 60));
        fwrite(stream: $this->successLogHandle, data: $header);
        fwrite(stream: $this->errorLogHandle, data: $header);
    }

    private function closeLogFiles(): void
    {
        $this->flushLogBuffers();

        if ($this->successLogHandle) {
            fclose(stream: $this->successLogHandle);
            $this->successLogHandle = null;
        }
        if ($this->errorLogHandle) {
            fclose(stream: $this->errorLogHandle);
            $this->errorLogHandle = null;
        }
    }

    private function logSuccess(string $message): void
    {
        $this->successLogBuffer[] = sprintf('[%s] %s', date(format: 'Y-m-d H:i:s'), $message);
    }

    private function logError(string $message): void
    {
        $this->errorLogBuffer[] = sprintf('[%s] %s', date(format: 'Y-m-d H:i:s'), $message);
    }

    private function flushLogBuffers(): void
    {
        if ($this->successLogHandle && !empty($this->successLogBuffer)) {
            fwrite(stream: $this->successLogHandle, data: implode(separator: "\n", array: $this->successLogBuffer) . "\n");
            $this->successLogBuffer = [];
        }

        if ($this->errorLogHandle && !empty($this->errorLogBuffer)) {
            fwrite(stream: $this->errorLogHandle, data: implode(separator: "\n", array: $this->errorLogBuffer) . "\n");
            $this->errorLogBuffer = [];
        }
    }
}
