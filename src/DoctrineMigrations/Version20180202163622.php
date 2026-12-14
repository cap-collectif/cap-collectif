<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180202163622 extends AbstractMigration
{
    protected $siteParamer = [
        'keyname' => 'homepage.meta_description',
        'category' => 'pages.homepage',
        'value' => '',
        'position' => 101,
        'is_social_network_description' => 1,
        'type' => 0,
    ];

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }

    public function postUp(Schema $schema): void
    {
        $this->connection->delete(table: 'site_parameter', criteria: ['keyname' => 'homepage.meta_description']);
        $this->write(
            message: '-> Removed old "homepage.meta_description". Now using "homepage.metadescription"'
        );
    }

    public function postDown(Schema $schema): void
    {
        $this->connection->insert(table: 'site_parameter', data: $this->siteParamer);
        $this->write(message: '-> Re-added old "homepage.meta_description"');
    }
}
