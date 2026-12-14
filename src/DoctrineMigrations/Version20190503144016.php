<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190503144016 extends AbstractMigration
{
    public function preUp(Schema $schema): void
    {
        $table = 'event';
        $data = $this->connection->fetchAllAssociative(query: 'SELECT id, slug FROM ' . $table);
        $slugs = [];

        foreach ($data as $key2 => $d) {
            $slugs[$key2] = $d['slug'];
        }
        $duplicates = array_diff_assoc($slugs, array_unique(array: $slugs));
        foreach ($duplicates as $key => $duplicate) {
            echo 'Updating slug : ' . $duplicate;
            $this->connection->update(
                table: $table,
                data: ['slug' => $duplicate . '-' . $key],
                criteria: ['id' => $data[$key]['id']]
            );
        }
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_3BAE0AA7989D9B62 ON event (slug)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP INDEX UNIQ_3BAE0AA7989D9B62 ON event');
    }
}
