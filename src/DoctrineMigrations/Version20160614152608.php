<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160614152608 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE proposal_category (id INT AUTO_INCREMENT NOT NULL, form_id INT NOT NULL, name VARCHAR(100) NOT NULL, updated_at DATETIME NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_E71725E95FF69B7D (form_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE proposal_category ADD CONSTRAINT FK_E71725E95FF69B7D FOREIGN KEY (form_id) REFERENCES proposal_form (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'ALTER TABLE proposal ADD category_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE proposal ADD CONSTRAINT FK_BFE5947212469DE2 FOREIGN KEY (category_id) REFERENCES proposal_category (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_BFE5947212469DE2 ON proposal (category_id)');
        $this->addSql(
            sql: 'ALTER TABLE proposal_form ADD category_help_text VARCHAR(255) DEFAULT NULL, ADD using_themes TINYINT(1) NOT NULL, ADD theme_mandatory TINYINT(1) NOT NULL, ADD using_categories TINYINT(1) NOT NULL, ADD category_mandatory TINYINT(1) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal DROP FOREIGN KEY FK_BFE5947212469DE2');
        $this->addSql(sql: 'DROP TABLE proposal_category');
        $this->addSql(sql: 'DROP INDEX IDX_BFE5947212469DE2 ON proposal');
        $this->addSql(sql: 'ALTER TABLE proposal DROP category_id');
        $this->addSql(
            sql: 'ALTER TABLE proposal_form DROP category_help_text, DROP using_themes, DROP theme_mandatory, DROP using_categories, DROP category_mandatory'
        );
    }
}
