<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203120100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add explicit user anonymization eligibility date';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user ADD anonymization_eligibility_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user DROP anonymization_eligibility_at');
    }
}
