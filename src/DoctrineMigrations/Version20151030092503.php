<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20151030092503 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => '1. Arguments pour'],
            criteria: ['title' => 'Arguments pour']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => '2. Arguments contre'],
            criteria: ['title' => 'Arguments contre']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => '3. Modifications suggérées'],
            criteria: ['title' => 'Modifications suggérées']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => '4. Points de vigilance'],
            criteria: ['title' => 'Points de vigilance']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => '5. Sources'],
            criteria: ['title' => 'Sources']
        );

        // Publish articles children that are not ignored or divided
        $articles = $this->connection->executeQuery(
            sql: '
            SELECT se.id, se.path
            FROM synthesis_element se
            WHERE (se.linked_data_class LIKE ? OR se.linked_data_class LIKE ?)
            AND se.archived = 1 AND se.published = 1
        ',
            params: ['%Opinion', '%OpinionVersion']
        );

        foreach ($articles as $a) {
            $this->connection->executeStatement(
                sql: '
                UPDATE synthesis_element
                SET archived = 1, published = 1
                WHERE path LIKE ?
                AND archived = 0
            ',
                params: [$a['path'] . '%']
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => 'Arguments pour'],
            criteria: ['title' => '1. Arguments pour']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => 'Arguments contre'],
            criteria: ['title' => '2. Arguments contre']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => 'Modifications suggérées'],
            criteria: ['title' => '3. Modifications suggérées']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => 'Points de vigilance'],
            criteria: ['title' => '4. Points de vigilance']
        );
        $this->connection->update(
            table: 'synthesis_element',
            data: ['title' => 'Sources'],
            criteria: ['title' => '5. Sources']
        );
    }
}
