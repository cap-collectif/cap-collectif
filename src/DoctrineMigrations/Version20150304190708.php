<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150304190708 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE comment ADD event_id INT DEFAULT NULL, ADD objectType VARCHAR(255) NOT NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE comment ADD CONSTRAINT FK_9474526C71F7E88B FOREIGN KEY (event_id) REFERENCES event (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_9474526C71F7E88B ON comment (event_id)');
        $this->addSql(
            sql: 'ALTER TABLE event ADD comments_count INT NOT NULL, ADD is_commentable TINYINT(1) NOT NULL'
        );
        $this->addSql(sql: 'ALTER TABLE idea ADD is_commentable TINYINT(1) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE comment DROP FOREIGN KEY FK_9474526C71F7E88B');
        $this->addSql(sql: 'DROP INDEX IDX_9474526C71F7E88B ON comment');
        $this->addSql(sql: 'ALTER TABLE comment DROP event_id, DROP objectType');
        $this->addSql(sql: 'ALTER TABLE event DROP comments_count, DROP is_commentable');
        $this->addSql(sql: 'ALTER TABLE idea DROP is_commentable');
    }
}
