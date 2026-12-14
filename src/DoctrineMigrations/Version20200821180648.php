<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200821180648 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'remove latMap and lngMap';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal_form DROP lat_map, DROP lng_map');
    }

    public function postDown(Schema $schema): void
    {
        $forms = $this->connection->fetchAllAssociative(query: 'SELECT id, map_center FROM proposal_form');
        foreach ($forms as $row) {
            if ($row['map_center']) {
                $coordinates = self::getCoordinatesFromJson(json: $row['map_center']);
                $this->connection->update(
                    table: 'proposal_form',
                    data: [
                        'lat_map' => $coordinates['lat'],
                        'lng_map' => $coordinates['lng'],
                    ],
                    criteria: ['id' => $row['id']]
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE proposal_form ADD lat_map DOUBLE PRECISION DEFAULT NULL, ADD lng_map DOUBLE PRECISION DEFAULT NULL'
        );
    }

    private static function getCoordinatesFromJson(string $json): array
    {
        return json_decode(json: $json, associative: true)[0]['geometry']['location'];
    }
}
