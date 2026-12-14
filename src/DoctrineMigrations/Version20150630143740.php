<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150630143740 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE comment ADD parent_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE comment ADD CONSTRAINT FK_9474526C727ACA70 FOREIGN KEY (parent_id) REFERENCES comment (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_9474526C727ACA70 ON comment (parent_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE comment DROP FOREIGN KEY FK_9474526C727ACA70');
        $this->addSql(sql: 'DROP INDEX IDX_9474526C727ACA70 ON comment');
        $this->addSql(sql: 'ALTER TABLE comment DROP parent_id');
    }
}
