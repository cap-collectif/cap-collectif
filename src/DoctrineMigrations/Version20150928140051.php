<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150928140051 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE comment ADD validated TINYINT(1) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE argument ADD validated TINYINT(1) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE idea ADD validated TINYINT(1) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE opinion ADD validated TINYINT(1) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE opinion_version ADD validated TINYINT(1) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE source ADD validated TINYINT(1) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE argument DROP validated');
        $this->addSql(sql: 'ALTER TABLE comment DROP validated');
        $this->addSql(sql: 'ALTER TABLE idea DROP validated');
        $this->addSql(sql: 'ALTER TABLE opinion DROP validated');
        $this->addSql(sql: 'ALTER TABLE opinion_version DROP validated');
        $this->addSql(sql: 'ALTER TABLE source DROP validated');
    }
}
