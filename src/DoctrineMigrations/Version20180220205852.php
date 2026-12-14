<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180220205852 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE UNIQUE INDEX questionnaire_position_unique ON questionnaire_abstractquestion (questionnaire_id, position)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX proposal_form_position_unique ON questionnaire_abstractquestion (proposal_form_id, position)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX registration_form_position_unique ON questionnaire_abstractquestion (registration_form_id, position)'
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP INDEX questionnaire_position_unique ON questionnaire_abstractquestion');
        $this->addSql(sql: 'DROP INDEX proposal_form_position_unique ON questionnaire_abstractquestion');
        $this->addSql(
            sql: 'DROP INDEX registration_form_position_unique ON questionnaire_abstractquestion'
        );
    }
}
