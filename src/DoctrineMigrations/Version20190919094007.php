<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190919094007 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE source ADD moderation_token VARCHAR(255)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_5F8A7F73AC6D46AF ON source (moderation_token)');
        $this->addSql(sql: 'ALTER TABLE comment ADD moderation_token VARCHAR(255)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_9474526CAC6D46AF ON comment (moderation_token)');
        $this->addSql(sql: 'ALTER TABLE proposal ADD moderation_token VARCHAR(255)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_BFE59472AC6D46AF ON proposal (moderation_token)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP INDEX UNIQ_9474526CAC6D46AF ON comment');
        $this->addSql(sql: 'ALTER TABLE comment DROP moderation_token');
        $this->addSql(sql: 'DROP INDEX UNIQ_BFE59472AC6D46AF ON proposal');
        $this->addSql(sql: 'ALTER TABLE proposal DROP moderation_token');
        $this->addSql(sql: 'DROP INDEX UNIQ_5F8A7F73AC6D46AF ON source');
        $this->addSql(sql: 'ALTER TABLE source DROP moderation_token');
    }

    public function postUp(Schema $schema): void
    {
        $tokenGenerator = new TokenGenerator();

        $this->write(message: '-> Adding moderation token for existing source...');
        $sources = $this->connection->fetchAllAssociative(query: 'SELECT id from source');
        foreach ($sources as $source) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'source',
                data: ['moderation_token' => $token],
                criteria: ['id' => $source['id']]
            );
        }

        $this->write(message: '-> Adding moderation token for existing comment...');
        $comments = $this->connection->fetchAllAssociative(query: 'SELECT id from comment');
        foreach ($comments as $comment) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'comment',
                data: ['moderation_token' => $token],
                criteria: ['id' => $comment['id']]
            );
        }

        $this->write(message: '-> Adding moderation token for existing proposal...');
        $proposals = $this->connection->fetchAllAssociative(query: 'SELECT id from proposal');
        foreach ($proposals as $proposal) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'proposal',
                data: ['moderation_token' => $token],
                criteria: ['id' => $proposal['id']]
            );
        }
    }
}
