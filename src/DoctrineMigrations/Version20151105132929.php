<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20151105132929 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE answer (id INT AUTO_INCREMENT NOT NULL, author_id INT NOT NULL, updated_at DATETIME NOT NULL, title VARCHAR(255) DEFAULT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_DADD4A25F675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE answer ADD CONSTRAINT FK_DADD4A25F675F31B FOREIGN KEY (author_id) REFERENCES fos_user (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'ALTER TABLE opinion ADD answer_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE opinion ADD CONSTRAINT FK_AB02B027AA334807 FOREIGN KEY (answer_id) REFERENCES answer (id)'
        );
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_AB02B027AA334807 ON opinion (answer_id)');
        $this->addSql(sql: 'ALTER TABLE opinion_version ADD answer_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE opinion_version ADD CONSTRAINT FK_52AD19DDAA334807 FOREIGN KEY (answer_id) REFERENCES answer (id)'
        );
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_52AD19DDAA334807 ON opinion_version (answer_id)');
        $this->addSql(sql: 'ALTER TABLE proposal ADD answer_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_BFE59472AA334807 FOREIGN KEY (answer_id) REFERENCES answer (id)'
        );
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_BFE59472AA334807 ON proposal (answer_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE opinion DROP FOREIGN KEY FK_AB02B027AA334807');
        $this->addSql(sql: 'ALTER TABLE opinion_version DROP FOREIGN KEY FK_52AD19DDAA334807');
        $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_BFE59472AA334807');
        $this->addSql(sql: 'DROP TABLE answer');
        $this->addSql(sql: 'DROP INDEX UNIQ_AB02B027AA334807 ON opinion');
        $this->addSql(sql: 'ALTER TABLE opinion DROP answer_id');
        $this->addSql(sql: 'DROP INDEX UNIQ_52AD19DDAA334807 ON opinion_version');
        $this->addSql(sql: 'ALTER TABLE opinion_version DROP answer_id');
        $this->addSql(sql: 'DROP INDEX UNIQ_BFE59472AA334807 ON proposal');
        $this->addSql(sql: 'ALTER TABLE proposal DROP answer_id');
    }
}
