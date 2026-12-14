<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160429173112 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE step ADD verification ENUM(\'none\', \'sms\')');
        $this->addSql(
            sql: 'ALTER TABLE fos_user ADD phone_confirmation_code INT DEFAULT NULL, ADD phone_confirmation_sent_at DATETIME DEFAULT NULL, ADD phone_confirmed TINYINT(1) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE fos_user DROP phone_confirmation_code, DROP phone_confirmation_sent_at, DROP phone_confirmed'
        );
        $this->addSql(sql: 'ALTER TABLE step DROP verification');
    }
}
