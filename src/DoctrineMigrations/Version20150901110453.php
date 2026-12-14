<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150901110453 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->connection->executeQuery(sql: 'UPDATE opinion_type SET vote_widget_type = ?', params: [2]);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
