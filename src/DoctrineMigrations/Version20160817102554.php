<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160817102554 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal_form ADD district_mandatory TINYINT(1)');
        $this->addSql(sql: 'UPDATE proposal_form SET district_mandatory=0');
        $this->addSql(sql: 'ALTER TABLE proposal_form MODIFY district_mandatory TINYINT(1) NOT NULL');

        $this->addSql(sql: 'ALTER TABLE proposal_form ADD using_district TINYINT(1)');
        $this->addSql(sql: 'UPDATE proposal_form SET using_district=0');
        $this->addSql(sql: 'ALTER TABLE proposal_form MODIFY using_district TINYINT(1) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal_form DROP district_mandatory, DROP using_district');
    }
}
