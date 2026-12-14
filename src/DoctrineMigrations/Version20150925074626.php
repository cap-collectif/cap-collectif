<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20150925074626 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );
    }

    public function postUp(Schema $schema): void
    {
        $opinionVotes = $this->connection->fetchAllAssociative(
            query: 'SELECT id FROM votes v WHERE v.confirmed = 0 AND v.voteType = "opinion"'
        );
        $opinionVersionVotes = $this->connection->fetchAllAssociative(
            query: 'SELECT id FROM votes v WHERE v.confirmed = 0 AND v.voteType = "opinionVersion"'
        );
        $argumentVotes = $this->connection->fetchAllAssociative(
            query: 'SELECT id FROM votes v WHERE v.confirmed = 0 AND v.voteType = "argument"'
        );
        $sourceVotes = $this->connection->fetchAllAssociative(
            query: 'SELECT id FROM votes v WHERE v.confirmed = 0 AND v.voteType = "source"'
        );

        $votes = array_merge($opinionVotes, $opinionVersionVotes, $argumentVotes, $sourceVotes);
        foreach ($votes as $vote) {
            $this->connection->delete(table: 'votes', criteria: ['id' => $vote['id']]);
        }
        echo 'Deleted : ' . \count(value: $votes) . ' vote(s) !';
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );
    }
}
