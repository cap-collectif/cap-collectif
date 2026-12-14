<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150511181432 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->connection->update(
            table: 'menu_item',
            data: ['associated_features' => 'members_list'],
            criteria: ['is_deletable' => 0, 'link' => 'members']
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
