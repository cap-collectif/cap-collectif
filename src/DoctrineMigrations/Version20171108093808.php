<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * This migration create new global settings key for the organization name.
 */
class Version20171108093808 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $date = new \DateTime();
        $created = $date->format(format: 'Y-m-d H:i:s');

        $values = [
            'keyname' => 'global.site.organization_name',
            'value' => '',
            'created_at' => $created,
            'updated_at' => $created,
            'is_enabled' => 1,
            'position' => 2,
            'type' => 0,
            'category' => 'settings.global',
        ];

        $this->connection->insert(table: 'site_parameter', data: $values);
        $this->connection->update(
            table: 'site_parameter',
            data: ['position' => 3],
            criteria: ['keyname' => 'global.site.embed_js']
        );

        // Add consent external communication to the table user
        $this->addSql(
            sql: 'ALTER TABLE fos_user ADD consent_external_communication TINYINT(1) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->connection->delete(table: 'site_parameter', criteria: ['keyname' => 'global.site.organization_name']);
        $this->connection->update(
            table: 'site_parameter',
            data: ['position' => 2],
            criteria: ['keyname' => 'global.site.embed_js']
        );

        // Remove consent external communication to the table user
        $this->addSql(sql: 'ALTER TABLE fos_user DROP consent_external_communication');
    }
}
