<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20170222161952 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );
    }

    public function postUp(Schema $schema): void
    {
        $deleteParameters = ['security.shield_mode.username', 'security.shield_mode.password'];
        foreach ($deleteParameters as $keyname) {
            $this->connection->delete(table: 'site_parameter', criteria: ['keyname' => $keyname]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );
    }
}
