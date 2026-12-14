<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20180201120618 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        for ($i = 0; $i < 10; ++$i) {
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE opinion_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, opinion_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE opinion_version_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, opinion_version_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE argument_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, argument_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE source_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, source_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE idea_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, idea_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE comment_id IS NOT NULL AND voter_id IS NOT NULL group by voter_id, comment_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE proposal_id IS NOT NULL AND voter_id IS NOT NULL AND selection_step_id IS NOT NULL group by voter_id, proposal_id, selection_step_id having count(*) > 1) AS something)'
            );
            $this->addSql(
                sql: 'DELETE FROM votes WHERE id IN (SELECT id FROM (SELECT * FROM votes WHERE proposal_id IS NOT NULL AND voter_id IS NOT NULL AND collect_step_id IS NOT NULL group by voter_id, proposal_id, collect_step_id having count(*) > 1) AS something)'
            );
        }
        $this->addSql(sql: 'CREATE UNIQUE INDEX opinion_vote_unique ON votes (voter_id, opinion_id)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX argument_vote_unique ON votes (voter_id, argument_id)');
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX opinion_version_vote_unique ON votes (voter_id, opinion_version_id)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX selection_step_vote_unique ON votes (voter_id, proposal_id, selection_step_id)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX collect_step_vote_unique ON votes (voter_id, proposal_id, collect_step_id)'
        );
        $this->addSql(sql: 'CREATE UNIQUE INDEX source_vote_unique ON votes (voter_id, source_id)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX comment_vote_unique ON votes (voter_id, comment_id)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX idea_vote_unique ON votes (voter_id, idea_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'DROP INDEX opinion_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX argument_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX opinion_version_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX selection_step_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX collect_step_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX source_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX comment_vote_unique ON votes');
        $this->addSql(sql: 'DROP INDEX idea_vote_unique ON votes');
    }
}
