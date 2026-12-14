<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250314114811 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schema modification and field additions for the participation process - collect step';
    }

    public function up(Schema $schema): void
    {
        if (!$this->hasColumn(tableName: 'fos_user', columnName: 'consent_privacy_policy')) {
            $this->addSql(sql: 'ALTER TABLE fos_user ADD consent_privacy_policy TINYINT(1) DEFAULT 0 NOT NULL');
        }
        if (!$this->hasColumn(tableName: 'participant', columnName: 'media_id')) {
            $this->addSql(sql: 'ALTER TABLE participant ADD media_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\'');
        }
        if (!$this->hasColumn(tableName: 'participant', columnName: 'consent_privacy_policy')) {
            $this->addSql(sql: 'ALTER TABLE participant ADD consent_privacy_policy TINYINT(1) DEFAULT 0 NOT NULL');
        }
        if (!$this->hasForeignKey(tableName: 'participant', foreignKeyName: 'FK_D79F6B11EA9FDD75')) {
            $this->addSql(sql: 'ALTER TABLE participant ADD CONSTRAINT FK_D79F6B11EA9FDD75 FOREIGN KEY (media_id) REFERENCES media__media (id) ON DELETE SET NULL');
        }
        if (!$this->hasIndex(tableName: 'participant', indexName: 'IDX_D79F6B11EA9FDD75')) {
            $this->addSql(sql: 'CREATE INDEX IDX_D79F6B11EA9FDD75 ON participant (media_id)');
        }
        if (!$this->hasColumn(tableName: 'proposal', columnName: 'participant_id')) {
            $this->addSql(sql: 'ALTER TABLE proposal ADD participant_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\'');
        }
        if (!$this->hasColumn(tableName: 'proposal', columnName: 'email_token')) {
            $this->addSql(sql: 'ALTER TABLE proposal ADD email_token TINYTEXT DEFAULT NULL');
        }
        if (!$this->hasColumn(tableName: 'proposal', columnName: 'completion_status')) {
            $this->addSql(sql: 'ALTER TABLE proposal ADD completion_status VARCHAR(255) DEFAULT \'COMPLETED\' NOT NULL');
        }
        if (!$this->hasForeignKey(tableName: 'proposal', foreignKeyName: 'FK_BFE594729D1C3019')) {
            $this->addSql(sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_BFE594729D1C3019 FOREIGN KEY (participant_id) REFERENCES participant (id)');
        }
        if (!$this->hasIndex(tableName: 'proposal', indexName: 'IDX_BFE594729D1C3019')) {
            $this->addSql(sql: 'CREATE INDEX IDX_BFE594729D1C3019 ON proposal (participant_id)');
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->hasColumn(tableName: 'fos_user', columnName: 'consent_privacy_policy')) {
            $this->addSql(sql: 'ALTER TABLE fos_user DROP consent_privacy_policy');
        }
        if ($this->hasForeignKey(tableName: 'participant', foreignKeyName: 'FK_D79F6B11EA9FDD75')) {
            $this->addSql(sql: 'ALTER TABLE participant DROP FOREIGN KEY FK_D79F6B11EA9FDD75');
        }
        if ($this->hasIndex(tableName: 'participant', indexName: 'IDX_D79F6B11EA9FDD75')) {
            $this->addSql(sql: 'DROP INDEX IDX_D79F6B11EA9FDD75 ON participant');
        }
        if ($this->hasColumn(tableName: 'participant', columnName: 'media_id')) {
            $this->addSql(sql: 'ALTER TABLE participant DROP media_id');
        }
        if ($this->hasColumn(tableName: 'participant', columnName: 'consent_privacy_policy')) {
            $this->addSql(sql: 'ALTER TABLE participant DROP consent_privacy_policy');
        }
        if ($this->hasForeignKey(tableName: 'proposal', foreignKeyName: 'FK_BFE594729D1C3019')) {
            $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_BFE594729D1C3019');
        }
        if ($this->hasIndex(tableName: 'proposal', indexName: 'IDX_BFE594729D1C3019')) {
            $this->addSql(sql: 'DROP INDEX IDX_BFE594729D1C3019 ON proposal');
        }
        if ($this->hasColumn(tableName: 'proposal', columnName: 'participant_id')) {
            $this->addSql(sql: 'ALTER TABLE proposal DROP participant_id');
        }
        if ($this->hasColumn(tableName: 'proposal', columnName: 'email_token')) {
            $this->addSql(sql: 'ALTER TABLE proposal DROP email_token');
        }
        if ($this->hasColumn(tableName: 'proposal', columnName: 'completion_status')) {
            $this->addSql(sql: 'ALTER TABLE proposal DROP completion_status');
        }
    }

    private function hasColumn(string $tableName, string $columnName): bool
    {
        return \array_key_exists(
            key: strtolower(string: $columnName),
            array: array_change_key_case(array: $this->connection->getSchemaManager()->listTableColumns(table: $tableName), case: \CASE_LOWER)
        );
    }

    private function hasForeignKey(string $tableName, string $foreignKeyName): bool
    {
        return \array_key_exists(
            key: strtolower(string: $foreignKeyName),
            array: array_change_key_case(array: $this->connection->getSchemaManager()->listTableForeignKeys(table: $tableName), case: \CASE_LOWER)
        );
    }

    private function hasIndex(string $tableName, string $indexName): bool
    {
        return \array_key_exists(
            key: strtolower(string: $indexName),
            array: array_change_key_case(array: $this->connection->getSchemaManager()->listTableIndexes(table: $tableName), case: \CASE_LOWER)
        );
    }
}
