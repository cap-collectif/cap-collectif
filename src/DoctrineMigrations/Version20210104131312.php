<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210104131312 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'add debate as ProjectType';
    }

    public function up(Schema $schema): void
    {
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'global.debate')
            ->setParameter(key: 1, value: 'debate')
            ->setParameter(key: 2, value: '#7ED6DF')
            ->execute()
        ;
    }

    public function down(Schema $schema): void
    {
        $this->connection->delete(table: 'project_type', criteria: ['slug' => 'debate']);
    }
}
