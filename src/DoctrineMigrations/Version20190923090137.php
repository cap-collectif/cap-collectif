<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190923090137 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE source CHANGE moderation_token moderation_token VARCHAR(255) NOT NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE comment CHANGE moderation_token moderation_token VARCHAR(255) NOT NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE proposal CHANGE moderation_token moderation_token VARCHAR(255) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE comment CHANGE moderation_token moderation_token VARCHAR(255) DEFAULT NULL COLLATE utf8_unicode_ci'
        );
        $this->addSql(
            sql: 'ALTER TABLE proposal CHANGE moderation_token moderation_token VARCHAR(255) DEFAULT NULL COLLATE utf8_unicode_ci'
        );
        $this->addSql(
            sql: 'ALTER TABLE source CHANGE moderation_token moderation_token VARCHAR(255) DEFAULT NULL COLLATE utf8_unicode_ci'
        );
    }
}
