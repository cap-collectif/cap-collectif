<?php

namespace Application\Migrations;

use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180330112444 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE user_following_proposal ADD notified_of VARCHAR(255) NOT NULL');
        $this->addSql(sql: 'ALTER TABLE selection ADD created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE selection DROP created_at');
        $this->addSql(sql: 'ALTER TABLE user_following_proposal DROP notified_of');
    }

    public function postUp(Schema $schema): void
    {
        $followers = $this->connection->fetchAllAssociative(
            query: 'SELECT id from user_following_proposal'
        );
        foreach ($followers as $follower) {
            $this->connection->update(
                table: 'user_following_proposal',
                data: ['notified_of' => FollowerNotifiedOfInterface::ALL],
                criteria: ['id' => $follower['id']]
            );
        }

        $proposals = $this->connection->fetchAllAssociative(
            query: 'SELECT id, created_at, author_id from proposal'
        );
        foreach ($proposals as $proposal) {
            $this->connection->update(
                table: 'user_following_proposal',
                data: ['notified_of' => FollowerNotifiedOfInterface::ALL],
                criteria: ['user_id' => $proposal['author_id'], 'proposal_id' => $proposal['id']]
            );
        }
    }
}
