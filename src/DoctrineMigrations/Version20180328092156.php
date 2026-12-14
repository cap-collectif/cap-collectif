<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180328092156 extends AbstractMigration
{
    protected $siteParamer = [
        'keyname' => 'charter.body',
        'category' => 'pages.charter',
        'position' => 1,
        'type' => 1,
        'is_enabled' => 1,
        'is_social_network_description' => 0,
    ];

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }

    public function postUp(Schema $schema): void
    {
        $defaultValues = [
            'is_enabled' => 1,
            'created_at' => (new \DateTime())->format(format: 'Y-m-d H:i:s'),
            'updated_at' => (new \DateTime())->format(format: 'Y-m-d H:i:s'),
        ];
        $request = $this->connection->fetchAllAssociative(
            query: "SELECT body FROM page WHERE slug = 'charte' LIMIT 1",
        );

        $menuItemChart = $this->connection->fetchAllAssociative(
            query: "SELECT * FROM menu_item WHERE link = 'pages/charte' LIMIT 1",
        );

        if (!empty($menuItemChart[0])) {
            $this->connection->delete(table: 'menu_item', criteria: ['link' => 'pages/charte']);
        }

        if (!empty($request[0])) {
            $this->siteParamer['value'] = $request[0]['body'];
        } else {
            $this->siteParamer['value'] = 'Charte blabla';
        }

        $this->connection->insert(
            table: 'site_parameter',
            data: array_merge($this->siteParamer, $defaultValues)
        );
        $this->write(message: '-> new site parameter');

        $this->connection->delete(table: 'page', criteria: ['slug' => 'charte']);
        $this->write(message: '-> delete charte page');
    }

    public function postDown(Schema $schema): void {}

    public function down(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }
}
