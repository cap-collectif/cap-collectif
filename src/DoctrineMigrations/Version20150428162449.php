<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150428162449 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }

    public function postUp(Schema $schema): void
    {
        // create menu active item color
        $prevColor = $this->connection->fetchOne(query: 'SELECT value from site_color where keyname= ?', params: [
            'color.main_menu.text_active',
        ]);

        $this->connection->update(
            table: 'site_color',
            data: ['title' => 'Libellés du menu actif'],
            criteria: ['keyname' => 'color.main_menu.text_active']
        );
        $this->connection->update(
            table: 'site_color',
            data: ['title' => 'Fond des éléments de menu au survol et actif'],
            criteria: ['keyname' => 'color.main_menu.bg_active']
        );

        $date = (new \DateTime())->format(format: 'Y-m-d H:i:s');
        $newColor = [
            'keyname' => 'color.main_menu.text_hover',
            'title' => 'Libellés du menu au survol',
            'value' => $prevColor,
            'position' => 25,
            'updated_at' => $date,
            'created_at' => $date,
            'is_enabled' => 1,
        ];

        $this->connection->insert(table: 'site_color', data: $newColor);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }

    public function postDown(Schema $schema): void
    {
        $this->connection->update(
            table: 'site_color',
            data: ['title' => 'Libellés du menu au survol et actif'],
            criteria: ['keyname' => 'color.main_menu.text_active']
        );

        $this->connection->update(
            table: 'site_color',
            data: ['title' => 'Fond des éléments de menu actif'],
            criteria: ['keyname' => 'color.main_menu.bg_active']
        );

        // delete footer title color
        $this->connection->delete(table: 'site_color', criteria: ['keyname' => 'color.main_menu.text_hover']);
    }
}
