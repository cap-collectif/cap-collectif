<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261120130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Track participant anonymization reminders queued by Mailchimp';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE participant ADD anonymization_reminder_message_id VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE participant DROP anonymization_reminder_message_id');
    }
}
