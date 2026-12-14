<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20180220205853 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user ADD paris_id VARCHAR(255) DEFAULT NULL');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_957A6479A162E52 ON fos_user (saml_id)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_957A6479D6F1A30E ON fos_user (paris_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'DROP INDEX UNIQ_957A6479A162E52 ON fos_user');
        $this->addSql(sql: 'DROP INDEX UNIQ_957A6479D6F1A30E ON fos_user');
        $this->addSql(sql: 'ALTER TABLE fos_user DROP paris_id');
    }
}
