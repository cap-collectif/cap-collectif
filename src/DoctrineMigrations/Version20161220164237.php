<?php

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

class Version20161220164237 extends IdToUuidMigration
{
    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'source');
        $this->migrate(tableName: 'district');
        $this->migrate(tableName: 'reply');
        $this->migrate(tableName: 'project');
    }
}
