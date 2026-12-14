<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261120150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add prior proposal moderation activation to collect steps';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: "ALTER TABLE step ADD is_proposal_moderation_enabled TINYINT(1) NOT NULL DEFAULT '0'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE step DROP is_proposal_moderation_enabled');
    }
}
