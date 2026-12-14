<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index user creation dates for the user export cursor';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user ADD INDEX user_created_at_idx (created_at), ALGORITHM=INPLACE, LOCK=NONE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user DROP INDEX user_created_at_idx, ALGORITHM=INPLACE, LOCK=NONE');
    }
}
