<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150324115324 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation DROP FOREIGN KEY FK_964685A63DA5256D');
        $this->addSql(sql: 'DROP INDEX IDX_964685A63DA5256D ON consultation');
        $this->addSql(sql: 'ALTER TABLE consultation DROP image_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation ADD image_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE consultation ADD CONSTRAINT FK_964685A63DA5256D FOREIGN KEY (image_id) REFERENCES media__media (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_964685A63DA5256D ON consultation (image_id)');
    }
}
