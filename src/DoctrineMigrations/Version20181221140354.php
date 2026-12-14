<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20181221140354 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'CREATE INDEX idx_author ON opinion (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX idx_author ON source (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX idx_author ON argument (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX idx_author ON opinion_version (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX idx_author ON proposal (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX idx_author ON reply (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX collectstep_voter_idx ON votes (voter_id, collect_step_id)');
        $this->addSql(
            sql: 'CREATE INDEX proposal_collectstep_idx ON votes (proposal_id, collect_step_id)'
        );
        $this->addSql(sql: 'CREATE INDEX proposal_comment_idx ON comment (id, proposal_id)');
        $this->addSql(sql: 'CREATE INDEX event_comment_idx ON comment (id, event_id)');
        $this->addSql(sql: 'CREATE INDEX parent_comment_idx ON comment (id, parent_id)');
        $this->addSql(sql: 'CREATE INDEX author_comment_idx ON comment (id, author_id)');
        $this->addSql(sql: 'CREATE INDEX post_comment_idx ON comment (id, post_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP INDEX idx_author ON argument');
        $this->addSql(sql: 'DROP INDEX idx_author ON opinion');
        $this->addSql(sql: 'DROP INDEX idx_author ON opinion_version');
        $this->addSql(sql: 'DROP INDEX idx_author ON proposal');
        $this->addSql(sql: 'DROP INDEX idx_author ON reply');
        $this->addSql(sql: 'DROP INDEX idx_author ON source');
        $this->addSql(sql: 'DROP INDEX collectstep_voter_idx ON votes');
        $this->addSql(sql: 'DROP INDEX proposal_collectstep_idx ON votes');
        $this->addSql(sql: 'DROP INDEX proposal_comment_idx ON comment');
        $this->addSql(sql: 'DROP INDEX event_comment_idx ON comment');
        $this->addSql(sql: 'DROP INDEX parent_comment_idx ON comment');
        $this->addSql(sql: 'DROP INDEX author_comment_idx ON comment');
        $this->addSql(sql: 'DROP INDEX post_comment_idx ON comment');
    }
}
