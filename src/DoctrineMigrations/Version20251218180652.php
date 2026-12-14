<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251218180652 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop unique constraints on media id foreign keys  to allow Media reuse across entities';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(sql: 'ALTER TABLE category_image DROP INDEX UNIQ_2D0E4B163DA5256D, ADD INDEX IDX_2D0E4B163DA5256D (image_id)');
        $this->addSql(sql: 'ALTER TABLE organization DROP INDEX UNIQ_C1EE637CF98F144A, ADD INDEX IDX_C1EE637CF98F144A (logo_id)');
        $this->addSql(sql: 'ALTER TABLE organization DROP INDEX UNIQ_C1EE637C684EC833, ADD INDEX IDX_C1EE637C684EC833 (banner_id)');
        $this->addSql(sql: 'ALTER TABLE page DROP INDEX UNIQ_140AB620EA9FDD75, ADD INDEX IDX_140AB620EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE proposal DROP INDEX UNIQ_BFE59472EA9FDD75, ADD INDEX IDX_BFE59472EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE source DROP INDEX UNIQ_5F8A7F73EA9FDD75, ADD INDEX IDX_5F8A7F73EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE source DROP FOREIGN KEY FK_5F8A7F73EA9FDD75');
        $this->addSql(sql: 'ALTER TABLE source ADD CONSTRAINT FK_5F8A7F73EA9FDD75 FOREIGN KEY (media_id) REFERENCES media__media (id) ON DELETE SET NULL');
        $this->addSql(sql: 'ALTER TABLE theme DROP INDEX UNIQ_9775E708EA9FDD75, ADD INDEX IDX_9775E708EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE video DROP INDEX UNIQ_7CC7DA2CEA9FDD75, ADD INDEX IDX_7CC7DA2CEA9FDD75 (media_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(sql: 'ALTER TABLE category_image DROP INDEX IDX_2D0E4B163DA5256D, ADD UNIQUE INDEX UNIQ_2D0E4B163DA5256D (image_id)');
        $this->addSql(sql: 'ALTER TABLE organization DROP INDEX IDX_C1EE637CF98F144A, ADD UNIQUE INDEX UNIQ_C1EE637CF98F144A (logo_id)');
        $this->addSql(sql: 'ALTER TABLE organization DROP INDEX IDX_C1EE637C684EC833, ADD UNIQUE INDEX UNIQ_C1EE637C684EC833 (banner_id)');
        $this->addSql(sql: 'ALTER TABLE page DROP INDEX IDX_140AB620EA9FDD75, ADD UNIQUE INDEX UNIQ_140AB620EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE proposal DROP INDEX IDX_BFE59472EA9FDD75, ADD UNIQUE INDEX UNIQ_BFE59472EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE source DROP INDEX IDX_5F8A7F73EA9FDD75, ADD UNIQUE INDEX UNIQ_5F8A7F73EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE source DROP FOREIGN KEY FK_5F8A7F73EA9FDD75');
        $this->addSql(sql: 'ALTER TABLE source ADD CONSTRAINT FK_5F8A7F73EA9FDD75 FOREIGN KEY (media_id) REFERENCES media__media (id)');
        $this->addSql(sql: 'ALTER TABLE theme DROP INDEX IDX_9775E708EA9FDD75, ADD UNIQUE INDEX UNIQ_9775E708EA9FDD75 (media_id)');
        $this->addSql(sql: 'ALTER TABLE video DROP INDEX IDX_7CC7DA2CEA9FDD75, ADD UNIQUE INDEX UNIQ_7CC7DA2CEA9FDD75 (media_id)');
    }
}
