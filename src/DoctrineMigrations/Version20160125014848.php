<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160125014848 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->connection->update(
            table: 'site_parameter',
            data: ['category' => 'pages.projects'],
            criteria: ['category' => 'pages.consultations']
        );
        $this->connection->update(
            table: 'site_image',
            data: ['category' => 'pages.projects'],
            criteria: ['category' => 'pages.consultations']
        );
        $this->connection->update(
            table: 'site_color',
            data: ['category' => 'pages.projects'],
            criteria: ['category' => 'pages.consultations']
        );
    }

    public function down(Schema $schema): void {}
}
