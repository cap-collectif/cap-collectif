<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160106032849 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE votes ADD selection_step_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE votes ADD CONSTRAINT FK_518B7ACFDB15B87D FOREIGN KEY (selection_step_id) REFERENCES step (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_518B7ACFDB15B87D ON votes (selection_step_id)');
        $this->addSql(sql: 'ALTER TABLE step ADD votes_count INT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE fos_user ADD proposal_votes_count INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE fos_user DROP proposal_votes_count');
        $this->addSql(sql: 'ALTER TABLE step DROP votes_count');
        $this->addSql(sql: 'ALTER TABLE votes DROP FOREIGN KEY FK_518B7ACFDB15B87D');
        $this->addSql(sql: 'DROP INDEX IDX_518B7ACFDB15B87D ON votes');
        $this->addSql(sql: 'ALTER TABLE votes DROP selection_step_id');
    }
}
