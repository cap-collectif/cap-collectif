<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261028090100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store optional usage names for user accounts and participants.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user ADD usage_firstname VARCHAR(255) DEFAULT NULL, ADD usage_lastname VARCHAR(255) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE participant ADD usage_firstname VARCHAR(255) DEFAULT NULL, ADD usage_lastname VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user DROP usage_firstname, DROP usage_lastname');
        $this->addSql(sql: 'ALTER TABLE participant DROP usage_firstname, DROP usage_lastname');
    }
}
