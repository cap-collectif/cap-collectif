<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20170228175653 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE registration_form (id CHAR(36) NOT NULL COMMENT \'(DC2Type:guid)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE response ADD user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE response ADD CONSTRAINT FK_3E7B0BFBA76ED395 FOREIGN KEY (user_id) REFERENCES fos_user (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_3E7B0BFBA76ED395 ON response (user_id)');
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion ADD registration_form_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion ADD CONSTRAINT FK_3D2575641F87CEDB FOREIGN KEY (registration_form_id) REFERENCES registration_form (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'CREATE INDEX IDX_3D2575641F87CEDB ON questionnaire_abstractquestion (registration_form_id)'
        );
    }

    public function postUp(Schema $schema): void
    {
        $date = (new \DateTime())->format(format: 'Y-m-d H:i:s');

        $this->connection->insert(table: 'registration_form', data: [
            'id' => '1',
        ]);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion DROP FOREIGN KEY FK_3D2575641F87CEDB'
        );
        $this->addSql(sql: 'DROP TABLE registration_form');
        $this->addSql(sql: 'DROP INDEX IDX_3D2575641F87CEDB ON questionnaire_abstractquestion');
        $this->addSql(sql: 'ALTER TABLE questionnaire_abstractquestion DROP registration_form_id');
        $this->addSql(sql: 'ALTER TABLE response DROP FOREIGN KEY FK_3E7B0BFBA76ED395');
        $this->addSql(sql: 'DROP INDEX IDX_3E7B0BFBA76ED395 ON response');
        $this->addSql(sql: 'ALTER TABLE response DROP user_id');
    }
}
