<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150415150859 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation ADD published_at DATETIME NOT NULL');
        $this->addSql(
            sql: 'ALTER TABLE menu_item CHANGE isfullymodifiable is_fully_modifiable TINYINT(1) NOT NULL'
        );
    }

    public function postUp(Schema $schema): void
    {
        $this->connection->executeQuery(sql: 'UPDATE consultation c SET c.published_at = c.created_at');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation DROP published_at');
        $this->addSql(
            sql: 'ALTER TABLE menu_item CHANGE is_fully_modifiable isFullyModifiable TINYINT(1) NOT NULL'
        );
    }
}
