<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20170130181347 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(
            sql: 'ALTER TABLE fos_user ADD new_email_to_confirm VARCHAR(255) DEFAULT NULL, ADD new_email_confirmation_token VARCHAR(255) DEFAULT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            sql: 'ALTER TABLE fos_user DROP new_email_to_confirm, DROP new_email_confirmation_token'
        );
    }
}
