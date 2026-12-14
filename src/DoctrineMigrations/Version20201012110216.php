<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20201012110216 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'undraftAt';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal ADD undraft_at DATETIME DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE reply ADD undraft_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE proposal DROP undraft_at');
        $this->addSql(sql: 'ALTER TABLE reply DROP undraft_at');
    }

    public function postUp(Schema $schema): void
    {
        $this->setUndraftAtForUndraftedEntities(type: 'proposal');
        $this->setUndraftAtForUndraftedEntities(type: 'reply');
    }

    private function setUndraftAtForUndraftedEntities(string $type): void
    {
        foreach ($this->getUndraftedEntities(type: $type) as $data) {
            $this->setUndraftAt(type: $type, data: $data);
        }
    }

    private function getUndraftedEntities(string $type): array
    {
        return $this->connection->fetchAllAssociative(
            query: "SELECT id, publishedAt, created_at FROM {$type} WHERE is_draft = false"
        );
    }

    private function setUndraftAt(string $type, array $data): void
    {
        $this->connection->update(
            table: $type,
            data: ['undraft_at' => $data['publishedAt'] ?? $data['created_at']],
            criteria: ['id' => $data['id']]
        );
    }
}
