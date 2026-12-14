<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261028090050 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remember skipped optional information across steps independently of requirement deletion.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user ADD skipped_optional_requirements LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql(sql: 'ALTER TABLE participant ADD skipped_optional_requirements LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:json)\'');

        $this->addSql(sql: 'SET @capco_skip_group_concat_max_len = @@SESSION.group_concat_max_len');
        $this->addSql(sql: 'SET SESSION group_concat_max_len = 4294967295');

        $fields = ['FIRSTNAME' => 'firstname', 'LASTNAME' => 'lastname', 'DATE_OF_BIRTH' => 'date_of_birth', 'POSTAL_ADDRESS' => 'postal_address', 'ZIP_CODE' => 'zip_code', 'USAGE_FIRSTNAME' => 'usage_firstname', 'USAGE_LASTNAME' => 'usage_lastname'];
        foreach (['fos_user' => ['user_requirement', 'user_id'], 'participant' => ['participant_requirement', 'participant_id']] as $table => [$answerTable, $identityColumn]) {
            $emptyValueConditions = [];
            foreach ($fields as $type => $column) {
                if ($schema->getTable(name: $table)->hasColumn(name: $column)) {
                    $emptyValueConditions[] = "WHEN '{$type}' THEN COALESCE(CHAR_LENGTH(owner.{$column}), 0) = 0";
                }
            }
            $emptyValue = implode(separator: ' ', array: $emptyValueConditions);

            $this->addSql(sql: <<<SQL
                UPDATE {$table} identity_record
                JOIN (
                    SELECT answer.{$identityColumn} AS identity_id,
                        CONCAT('[', GROUP_CONCAT(DISTINCT JSON_QUOTE(
                            CASE requirement.type WHEN 'CHECKBOX' THEN CONCAT('CHECKBOX:', requirement.id) ELSE requirement.type END
                        )), ']') AS history
                    FROM {$answerTable} answer
                    JOIN requirement ON requirement.id = answer.requirement_id
                    JOIN {$table} owner ON owner.id = answer.{$identityColumn}
                    WHERE requirement.optional = 1 AND answer.value = 0
                        AND (CASE requirement.type {$emptyValue} ELSE 1 END)
                    GROUP BY answer.{$identityColumn}
                ) skipped ON skipped.identity_id = identity_record.id
                SET identity_record.skipped_optional_requirements = skipped.history
                SQL);
        }

        $this->addSql(sql: 'SET SESSION group_concat_max_len = @capco_skip_group_concat_max_len');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user DROP skipped_optional_requirements');
        $this->addSql(sql: 'ALTER TABLE participant DROP skipped_optional_requirements');
    }
}
