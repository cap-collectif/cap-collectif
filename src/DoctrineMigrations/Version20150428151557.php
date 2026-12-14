<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150428151557 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }

    public function postUp(Schema $schema): void
    {
        $menu = $this->connection->fetchOne(query: 'SELECT id from menu where type = ?', params: [1]);

        $this->connection->update(
            table: 'menu_item',
            data: ['menu_id' => $menu],
            criteria: ['link' => 'members', 'is_deletable' => 0]
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
