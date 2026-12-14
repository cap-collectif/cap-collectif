<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261120150100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remember whether a proposal requires prior moderation at submission time';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: "ALTER TABLE proposal ADD requires_prior_moderation TINYINT(1) DEFAULT '0' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE proposal DROP requires_prior_moderation');
    }
}
