<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261112120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an opt-in setting for simple vote confirmation emails';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE step ADD send_vote_confirmation_email TINYINT(1) DEFAULT 0');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE step DROP send_vote_confirmation_email');
    }
}
