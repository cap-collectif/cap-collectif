<?php

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

class Version20171011142013 extends IdToUuidMigration
{
    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'question_choice');
        $this->migrate(tableName: 'progress_step');
    }
}
