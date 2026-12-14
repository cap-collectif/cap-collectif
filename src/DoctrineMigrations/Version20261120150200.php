<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261120150200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the administrator and date of the latest proposal moderation decision';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: "ALTER TABLE proposal ADD moderated_by_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:guid)', ADD moderated_at DATETIME DEFAULT NULL");
        $this->addSql(sql: 'CREATE INDEX IDX_PROPOSAL_MODERATED_BY ON proposal (moderated_by_id)');
        $this->addSql(sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_PROPOSAL_MODERATED_BY FOREIGN KEY (moderated_by_id) REFERENCES fos_user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_PROPOSAL_MODERATED_BY');
        $this->addSql(sql: 'DROP INDEX IDX_PROPOSAL_MODERATED_BY ON proposal');
        $this->addSql(sql: 'ALTER TABLE proposal DROP moderated_by_id, DROP moderated_at');
    }
}
