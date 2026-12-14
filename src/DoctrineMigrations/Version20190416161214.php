<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20190416161214 extends AbstractMigration
{
    public function preUp(Schema $schema): void
    {
        foreach (['project', 'theme', 'page'] as $table) {
            $data = $this->connection->fetchAllAssociative(query: 'SELECT * FROM ' . $table);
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
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 ON project (slug)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_9775E708989D9B62 ON theme (slug)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_140AB620989D9B62 ON page (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'DROP INDEX UNIQ_140AB620989D9B62 ON page');
        $this->addSql(sql: 'DROP INDEX UNIQ_2FB3D0EE989D9B62 ON project');
        $this->addSql(sql: 'DROP INDEX UNIQ_9775E708989D9B62 ON theme');
    }
}
