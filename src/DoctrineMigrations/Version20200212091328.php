<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\DoctrineMigrations\IdToUuidMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20200212091328 extends IdToUuidMigration
{
    public function postUp(Schema $schema): void
    {
        $this->migrate(tableName: 'user_type_translation');
    }
}
