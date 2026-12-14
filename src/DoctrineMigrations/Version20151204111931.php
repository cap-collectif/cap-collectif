<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20151204111931 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $users = $this->connection->fetchAllAssociative(query: 'SELECT id FROM fos_user WHERE slug = ?', params: [
            '',
        ]);
        foreach ($users as $user) {
            $newSlug = substr(string: md5(string: uniqid(prefix: random_int(min: 0, max: mt_getrandmax()), more_entropy: true)), offset: 0, length: 10);
            $this->connection->update(table: 'fos_user', data: ['slug' => $newSlug], criteria: ['id' => $user['id']]);
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
