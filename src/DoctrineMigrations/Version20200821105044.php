<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200821105044 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'replace proposalform.lat and .lng by .mapCenter';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal_form ADD map_center LONGTEXT DEFAULT NULL');
    }

    public function postUp(Schema $schema): void
    {
        $latLng = $this->connection->fetchAllAssociative(
            query: 'SELECT id, lat_map, lng_map FROM proposal_form'
        );
        foreach ($latLng as $row) {
            if ($row['lat_map'] && $row['lng_map']) {
                $this->connection->update(
                    table: 'proposal_form',
                    data: [
                        'map_center' => self::generateJSONFromCoordinates(
                            lat: $row['lat_map'],
                            lng: $row['lng_map']
                        ),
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

        $this->addSql(sql: 'ALTER TABLE proposal_form DROP map_center');
    }

    private static function generateJSONFromCoordinates(string $lat, string $lng): string
    {
        return json_encode(value: [
            0 => [
                'geometry' => [
                    'location_type' => 'GEOMETRIC_CENTER',
                    'location' => [
                        'lat' => $lat,
                        'lng' => $lng,
                    ],
                ],
            ],
        ]);
    }
}
