<?php

namespace Capco\AppBundle\Command;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(name: 'capco:anonymize_users_from_csv', description: 'Anonymize users from a CSV file')]
class AnonymizeUsersFromCsvCommand extends Command
{
    private const STOP_WATCH_EVENT = 'ANONYMIZE_USERS';

    private const ALLOWED_FIELDS = ['email', 'openid_id', 'id'];

    private readonly Connection $connection;

    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
        $this->connection = $this->entityManager->getConnection();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(name: 'file', mode: InputArgument::REQUIRED, description: 'Absolute path to the CSV file')
            ->addOption(name: 'field', shortcut: null, mode: InputArgument::OPTIONAL, description: 'Field to match user (email or openid_id or id)', default: 'email')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $filePath = $input->getArgument(name: 'file');

        if (!file_exists(filename: $filePath)) {
            $io->error(message: "File not found: {$filePath}");

            return Command::FAILURE;
        }

        $fileSystem = new Filesystem();
        $tempFilePath = '/tmp/anonymize_users.csv';
        $fileSystem->copy(originFile: $filePath, targetFile: $tempFilePath);

        $io->info(message: "Starting anonymizing users from: {$filePath}");

        $field = $input->getOption(name: 'field');

        if (!\in_array(needle: $field, haystack: self::ALLOWED_FIELDS)) {
            $io->error(message: "Invalid field: {$field}, allowed values: " . implode(separator: ', ', array: self::ALLOWED_FIELDS));

            return Command::FAILURE;
        }

        $stopwatch = new Stopwatch();
        $stopwatch->start(name: self::STOP_WATCH_EVENT);

        $this->createCSVTemporaryTable();
        $this->insertCSVDataInTemporaryTable(filename: $tempFilePath);
        $this->sanitizeRows();
        $this->createMatchingUsersTemporaryTable(field: $field);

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

        $io->info(message: 'Start Anonymizing Users');
        $this->anonymizeUser();

        $io->success(message: 'Anonymization completed');

        $event = $stopwatch->stop(name: self::STOP_WATCH_EVENT);

        $io->info(message: 'Start time: ' . $event->getStartTime());
        $io->info(message: 'End time: ' . $event->getEndTime());
        $io->info(message: 'Duration: ' . $event->getDuration());
        $io->info(message: 'Memory used: ' . $event->getMemory());

        return Command::SUCCESS;
    }

    private function createCSVTemporaryTable(string $tableName = 'temp_csv'): void
    {
        $this->connection->executeStatement(sql: "CREATE TEMPORARY TABLE {$tableName} (id VARCHAR(255))");
        $this->connection->executeStatement(sql: "CREATE INDEX idx_{$tableName} ON {$tableName} (id)");
    }

    private function insertCSVDataInTemporaryTable(string $filename, string $tableName = 'temp_csv'): void
    {
        $sql = <<<SQL
                        LOAD DATA INFILE '{$filename}'
                        INTO TABLE {$tableName}
                        FIELDS TERMINATED BY ','
                        LINES TERMINATED BY '\n'
                        (id)
            SQL;

        $this->connection->executeStatement(sql: $sql);
    }

    private function sanitizeRows(string $tableName = 'temp_csv'): void
    {
        $this->connection->executeStatement(sql: "UPDATE {$tableName} SET id = REPLACE(REPLACE(id, CHAR(13), ''), CHAR(10), '')");
    }

    private function createMatchingUsersTemporaryTable(string $field): void
    {
        $this->connection->executeStatement(sql: 'CREATE TEMPORARY TABLE matching_users (id VARCHAR(255), email VARCHAR(255))');
        $this->connection->executeStatement(sql: 'CREATE UNIQUE INDEX idx_matching_users_email ON matching_users(email)');
        $this->connection->executeStatement(sql: "INSERT INTO matching_users SELECT u.id, u.email FROM fos_user u JOIN temp_csv tmp on u.{$field} = tmp.id");
    }

    private function deleteMedias(): void
    {
        $sql = 'DELETE m
                FROM media__media m
                JOIN fos_user u ON m.id = u.media_id
                JOIN matching_users mu ON u.id = mu.id';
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

    private function anonymizeUser(): void
    {
        $sql = <<<'SQL'
                        UPDATE fos_user SET
                            email = NULL,
                            email_canonical = NULL,
                            username = 'global.user.anonymized',
                            deleted_account_at = NOW(),
                            password = NULL,
                            last_login = NULL,
                            media_id = NULL,
                            facebook_id = NULL,
                            facebook_url = NULL,
                            facebook_access_token = NULL,
                            cas_id = NULL,
                            twitter_id = NULL,
                            twitter_url = NULL,
                            twitter_access_token = NULL,
                            openid_id = NULL,
                            openid_access_token = NULL,
                            france_connect_id = NULL,
                            france_connect_data = NULL,
                            france_connect_access_token = NULL,
                            address = NULL,
                            address2 = NULL,
                            zip_code = NULL,
                            neighborhood = NULL,
                            phone = NULL,
                            city = NULL,
                            biography = NULL,
                            date_of_birth = NULL,
                            firstname = NULL,
                            usage_firstname = NULL,
                            usage_lastname = NULL,
                            lastname = NULL,
                            website = NULL,
                            gender = NULL,
                            locale = NULL,
                            locked = TRUE,
                            openid_sessions_id = null,
                            consent_external_communication = FALSE,
                            consent_internal_communication = FALSE,
                            email_confirmation_sent_at = NULL,
                            username_canonical = 'global.user.anonymized',
                            slug = CONCAT('utilisateursupprime-', UUID()),
                            updated_at = NOW()
                        WHERE id in (SELECT id FROM matching_users)
            SQL;

        $this->connection->executeStatement(sql: $sql);
    }
}
