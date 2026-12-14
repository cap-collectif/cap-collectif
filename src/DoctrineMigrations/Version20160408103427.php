<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20160408103427 extends AbstractMigration
{
    protected $questions = [];
    protected $qaq = [];

    public function preUp(Schema $schema): void
    {
        $this->connection->exec(sql: 'DELETE FROM question_choice');
        $this->questions = $this->connection->fetchAllAssociative(query: 'SELECT * FROM question');
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE reply (id INT AUTO_INCREMENT NOT NULL, author_id INT DEFAULT NULL, questionnaire_id INT DEFAULT NULL, updated_at DATETIME NOT NULL, created_at DATETIME NOT NULL, enabled TINYINT(1) NOT NULL, INDEX IDX_FDA8C6E0F675F31B (author_id), INDEX IDX_FDA8C6E0CE07E8FF (questionnaire_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(sql: 'ALTER TABLE proposal_response RENAME TO response');
        $this->addSql(sql: 'ALTER TABLE response ADD reply_id INT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE response ADD INDEX IDX_3E7B0BFB8A0E4E7F (reply_id)');
        $this->addSql(sql: 'ALTER TABLE response CHANGE question_id question_id INT NOT NULL');
        $this->addSql(
            sql: 'ALTER TABLE response CHANGE value value LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:json)\''
        );
        $this->addSql(
            sql: 'CREATE TABLE questionnaire (id INT AUTO_INCREMENT NOT NULL, step_id INT DEFAULT NULL, description LONGTEXT DEFAULT NULL, updated_at DATETIME NOT NULL, theme_help_text VARCHAR(255) DEFAULT NULL, district_help_text VARCHAR(255) DEFAULT NULL, multiple_replies_allowed TINYINT(1) DEFAULT NULL, modify_allowed TINYINT(1) DEFAULT NULL, created_at DATETIME NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_7A64DAF73B21E9C (step_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'CREATE TABLE questionnaire_abstractquestion (id INT AUTO_INCREMENT NOT NULL, questionnaire_id INT DEFAULT NULL, proposal_form_id INT DEFAULT NULL, question_id INT NOT NULL, position INT NOT NULL, INDEX IDX_3D257564CE07E8FF (questionnaire_id), INDEX IDX_3D257564A52AB36 (proposal_form_id), UNIQUE INDEX UNIQ_3D2575641E27F6BF (question_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE reply ADD CONSTRAINT FK_FDA8C6E0F675F31B FOREIGN KEY (author_id) REFERENCES fos_user (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE reply ADD CONSTRAINT FK_FDA8C6E0CE07E8FF FOREIGN KEY (questionnaire_id) REFERENCES questionnaire (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE response ADD CONSTRAINT FK_3E7B0BFB8A0E4E7F FOREIGN KEY (reply_id) REFERENCES reply (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE questionnaire ADD CONSTRAINT FK_7A64DAF73B21E9C FOREIGN KEY (step_id) REFERENCES step (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion ADD CONSTRAINT FK_3D257564CE07E8FF FOREIGN KEY (questionnaire_id) REFERENCES questionnaire (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion ADD CONSTRAINT FK_3D257564A52AB36 FOREIGN KEY (proposal_form_id) REFERENCES proposal_form (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion ADD CONSTRAINT FK_3D2575641E27F6BF FOREIGN KEY (question_id) REFERENCES question (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'ALTER TABLE step ADD replies_count INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE question_choice ADD image_id INT DEFAULT NULL, ADD description LONGTEXT DEFAULT NULL, ADD title VARCHAR(255) NOT NULL, ADD slug VARCHAR(255) NOT NULL, ADD position INT NOT NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE question_choice ADD CONSTRAINT FK_C6F6759A3DA5256D FOREIGN KEY (image_id) REFERENCES media__media (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_C6F6759A3DA5256D ON question_choice (image_id)');
        $this->addSql(sql: 'ALTER TABLE question DROP FOREIGN KEY FK_B6F7494EA52AB36');
        $this->addSql(sql: 'DROP INDEX IDX_B6F7494EA52AB36 ON question');
        $this->addSql(
            sql: 'ALTER TABLE question ADD type VARCHAR(255) NOT NULL, ADD question_type VARCHAR(255) NOT NULL, ADD random_question_choices TINYINT(1) DEFAULT NULL, ADD other_allowed TINYINT(1) DEFAULT NULL, DROP proposal_form_id, DROP questionType, DROP position, CHANGE helptext help_text LONGTEXT DEFAULT NULL'
        );
        $this->addSql(sql: 'ALTER TABLE fos_user ADD replies_count INT NOT NULL');
    }

    public function postUp(Schema $schema): void
    {
        foreach ($this->questions as $question) {
            $this->connection->insert(table: 'questionnaire_abstractquestion', data: [
                'questionnaire_id' => null,
                'proposal_form_id' => $question['proposal_form_id'],
                'question_id' => $question['id'],
                'position' => $question['position'],
            ]);
            $this->connection->update(
                table: 'question',
                data: [
                    'question_type' => 'simple',
                    'type' => $question['questionType'],
                    'other_allowed' => 0,
                    'random_question_choices' => 0,
                ],
                criteria: ['id' => $question['id']]
            );
        }
    }

    public function preDown(Schema $schema): void
    {
        $this->connection->exec(sql: 'DELETE FROM question_choice');
        $this->connection->delete(table: 'response', criteria: ['proposal_id' => null]);
        $this->questions = $this->connection->fetchAllAssociative(query: 'SELECT * FROM question');
        $this->qaq = $this->connection->fetchAllAssociative(
            query: 'SELECT * FROM questionnaire_abstractquestion'
        );
        foreach ($this->qaq as $qaq) {
            if (null === $qaq['proposal_form_id']) {
                $this->connection->delete(table: 'response', criteria: ['question_id' => $qaq['question_id']]);
                $this->connection->delete(table: 'question', criteria: ['id' => $qaq['question_id']]);
                $this->connection->delete(table: 'questionnaire_abstractquestion', criteria: ['id' => $qaq['id']]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE response DROP FOREIGN KEY FK_3E7B0BFB8A0E4E7F');
        $this->addSql(sql: 'ALTER TABLE response DROP reply_id');
        $this->addSql(sql: 'ALTER TABLE response CHANGE question_id question_id INT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE response CHANGE value value LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE response RENAME TO proposal_response');
        $this->addSql(sql: 'ALTER TABLE reply DROP FOREIGN KEY FK_FDA8C6E0CE07E8FF');
        $this->addSql(
            sql: 'ALTER TABLE questionnaire_abstractquestion DROP FOREIGN KEY FK_3D257564CE07E8FF'
        );
        $this->addSql(sql: 'DROP TABLE reply');
        $this->addSql(sql: 'DROP TABLE questionnaire');
        $this->addSql(sql: 'DROP TABLE questionnaire_abstractquestion');
        $this->addSql(sql: 'ALTER TABLE fos_user DROP replies_count');
        $this->addSql(
            sql: 'ALTER TABLE question ADD proposal_form_id INT DEFAULT NULL, ADD questionType INT NOT NULL, ADD position INT NOT NULL, DROP type, DROP question_type, DROP random_question_choices, DROP other_allowed, CHANGE help_text helpText LONGTEXT DEFAULT NULL COLLATE utf8_unicode_ci'
        );
        $this->addSql(
            sql: 'ALTER TABLE question ADD CONSTRAINT FK_B6F7494EA52AB36 FOREIGN KEY (proposal_form_id) REFERENCES proposal_form (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_B6F7494EA52AB36 ON question (proposal_form_id)');
        $this->addSql(sql: 'ALTER TABLE question_choice DROP FOREIGN KEY FK_C6F6759A3DA5256D');
        $this->addSql(sql: 'DROP INDEX IDX_C6F6759A3DA5256D ON question_choice');
        $this->addSql(
            sql: 'ALTER TABLE question_choice DROP image_id, DROP description, DROP title, DROP slug, DROP position'
        );
        $this->addSql(sql: 'ALTER TABLE step DROP replies_count');
    }

    public function postDown(Schema $schema): void
    {
        foreach ($this->questions as $question) {
            $this->connection->update(
                table: 'question',
                data: ['questionType' => $question['type']],
                criteria: ['id' => $question['id']]
            );
        }
        foreach ($this->qaq as $qaq) {
            $this->connection->update(
                table: 'question',
                data: ['proposal_form_id' => $qaq['proposal_form_id'], 'position' => $qaq['position']],
                criteria: ['id' => $qaq['question_id']]
            );
        }
        $this->connection->exec(
            sql: 'ALTER TABLE question CHANGE proposal_form_id proposal_form_id INT NOT NULL'
        );
    }
}
