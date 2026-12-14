<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align prior moderation columns and indexes with Doctrine mapping';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable(name: 'step')->getColumn(name: 'is_proposal_moderation_enabled')->getNotnull()) {
            $this->addSql(sql: "ALTER TABLE step CHANGE is_proposal_moderation_enabled is_proposal_moderation_enabled TINYINT(1) DEFAULT '0'");
        }

        $proposal = $schema->getTable(name: 'proposal');
        if ($proposal->hasIndex(name: 'IDX_PROPOSAL_MODERATED_BY')) {
            $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_PROPOSAL_MODERATED_BY');
            $this->addSql(sql: 'DROP INDEX IDX_PROPOSAL_MODERATED_BY ON proposal');
            if (!$proposal->hasIndex(name: 'IDX_BFE594728EDA19B0')) {
                $this->addSql(sql: 'CREATE INDEX IDX_BFE594728EDA19B0 ON proposal (moderated_by_id)');
            }
            $this->addSql(sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_PROPOSAL_MODERATED_BY FOREIGN KEY (moderated_by_id) REFERENCES fos_user (id) ON DELETE SET NULL');
        } elseif (!$proposal->hasIndex(name: 'IDX_BFE594728EDA19B0')) {
            $this->addSql(sql: 'CREATE INDEX IDX_BFE594728EDA19B0 ON proposal (moderated_by_id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'UPDATE step SET is_proposal_moderation_enabled = 0 WHERE is_proposal_moderation_enabled IS NULL');
        $this->addSql(sql: "ALTER TABLE step CHANGE is_proposal_moderation_enabled is_proposal_moderation_enabled TINYINT(1) NOT NULL DEFAULT '0'");
        $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_PROPOSAL_MODERATED_BY');
        $this->addSql(sql: 'DROP INDEX IDX_BFE594728EDA19B0 ON proposal');
        $this->addSql(sql: 'CREATE INDEX IDX_PROPOSAL_MODERATED_BY ON proposal (moderated_by_id)');
        $this->addSql(sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_PROPOSAL_MODERATED_BY FOREIGN KEY (moderated_by_id) REFERENCES fos_user (id) ON DELETE SET NULL');
    }
}
