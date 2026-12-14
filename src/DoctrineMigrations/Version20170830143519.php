<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20170830143519 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_BFE59472AA334807');
        $this->addSql(sql: 'DROP INDEX UNIQ_BFE59472AA334807 ON proposal');
        $this->addSql(sql: 'ALTER TABLE proposal DROP answer_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE proposal ADD answer_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_BFE59472AA334807 FOREIGN KEY (answer_id) REFERENCES answer (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_BFE59472AA334807 ON proposal (answer_id)');
    }
}
