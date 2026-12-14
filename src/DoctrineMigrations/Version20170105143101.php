<?php

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

class Version20170105143101 extends IdToUuidMigration
{
    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'argument');
        $this->migrate(tableName: 'opinion');
        $this->migrate(tableName: 'opinion_version');
        $this->migrate(tableName: 'opinion_type');
        $this->migrate(tableName: 'opinion_type_appendix_type');
        $this->migrate(tableName: 'opinion_modals');
        $this->migrate(tableName: 'appendix_type');
        $this->migrate(tableName: 'opinion_appendices');
        $this->migrate(tableName: 'consultation_step_type');
    }
}
