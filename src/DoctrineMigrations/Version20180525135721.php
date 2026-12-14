<?php

namespace Application\Migrations;

use Capco\AppBundle\Entity\SiteParameter;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180525135721 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE site_parameter ADD help_text LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE site_parameter DROP help_text');
    }

    public function postUp(Schema $schema): void
    {
        $parameterTypes = SiteParameter::$types;

        $date = (new \DateTime())->format(format: 'Y-m-d H:i:s');
        $this->connection->insert(table: 'site_parameter', data: [
            'keyname' => 'snalytical-tracking-scripts-on-all-pages',
            'help_text' => 'for-analytical-scripts-only  script-desactivatable-by-user',
            'value' => '',
            'position' => 3,
            'category' => 'settings.global',
            'type' => $parameterTypes['javascript'],
            'created_at' => $date,
            'updated_at' => $date,
            'is_enabled' => 0,
        ]);
        $this->connection->insert(table: 'site_parameter', data: [
            'keyname' => 'ad-scripts-on-all-pages',
            'help_text' => 'reserved-for-ad-scripts  script-desactivatable-by-user',
            'value' => '',
            'position' => 3,
            'category' => 'settings.global',
            'type' => $parameterTypes['javascript'],
            'created_at' => $date,
            'updated_at' => $date,
            'is_enabled' => 0,
        ]);
    }

    public function postDown(Schema $schema): void
    {
        $this->connection->delete(table: 'site_image', criteria: [
            'keyname' => 'snalytical-tracking-scripts-on-all-pages',
        ]);
        $this->connection->delete(table: 'site_image', criteria: ['keyname' => 'ad-scripts-on-all-pages']);
    }
}
