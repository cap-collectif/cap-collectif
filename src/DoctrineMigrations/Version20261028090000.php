<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261028090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow requested participant information to be optional, preserving existing mandatory requirements.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE requirement ADD optional TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE requirement DROP optional');
    }
}
