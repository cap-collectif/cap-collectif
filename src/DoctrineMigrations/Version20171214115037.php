<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20171214115037 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE response CHANGE updated_at updated_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE response CHANGE updated_at updated_at DATETIME NOT NULL');
    }
}
