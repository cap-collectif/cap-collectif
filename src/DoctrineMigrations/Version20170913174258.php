<?php

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

class Version20170913174258 extends IdToUuidMigration
{
    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'category');
        $this->migrate(tableName: 'proposal_category');
    }
}
