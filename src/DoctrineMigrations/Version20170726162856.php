<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20170726162856 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE consultation_step_type ADD step_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_step_type ADD CONSTRAINT FK_64BADC9F73B21E9C FOREIGN KEY (step_id) REFERENCES step (id)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX UNIQ_64BADC9F73B21E9C ON consultation_step_type (step_id)'
        );
    }

    public function postUp(Schema $schema): void
    {
        $steps = $this->connection->fetchAllAssociative(query: 'SELECT * FROM step');
        foreach ($steps as $step) {
            if (null != $step['consultation_step_type_id']) {
                $this->connection->update(
                    table: 'consultation_step_type',
                    data: ['step_id' => $step['id']],
                    criteria: ['id' => $step['consultation_step_type_id']]
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation_step_type DROP FOREIGN KEY FK_64BADC9F73B21E9C');
        $this->addSql(sql: 'DROP INDEX UNIQ_64BADC9F73B21E9C ON consultation_step_type');
        $this->addSql(sql: 'ALTER TABLE consultation_step_type DROP step_id');
    }
}
