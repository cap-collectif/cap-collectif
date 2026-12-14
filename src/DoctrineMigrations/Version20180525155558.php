<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20180525155558 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE step ADD votes_ranking TINYINT(1) DEFAULT \'0\'');
        $this->addSql(sql: 'ALTER TABLE votes ADD position INT DEFAULT NULL');
    }

    public function down(Schema $schema): void {}
}
