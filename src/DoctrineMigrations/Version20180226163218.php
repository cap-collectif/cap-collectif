<?php

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

class Version20180226163218 extends IdToUuidMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'DROP INDEX questionnaire_position_unique ON questionnaire_abstractquestion');
    }

    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'questionnaire');
    }
}
