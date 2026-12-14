<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20151209165616 extends AbstractMigration
{
    private $links = [];

    public function preUp(Schema $schema): void
    {
        $this->links = $this->connection->fetchAllAssociative(
            query: '
            SELECT id, link_id
            FROM opinion
            WHERE link_id IS NOT NULL
        '
        );
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE opinion_relation (opinion_source INT NOT NULL, opinion_target INT NOT NULL, INDEX IDX_986BCBE056C341F3 (opinion_source), INDEX IDX_986BCBE04F26117C (opinion_target), PRIMARY KEY(opinion_source, opinion_target)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE opinion_relation ADD CONSTRAINT FK_986BCBE056C341F3 FOREIGN KEY (opinion_source) REFERENCES opinion (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE opinion_relation ADD CONSTRAINT FK_986BCBE04F26117C FOREIGN KEY (opinion_target) REFERENCES opinion (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'ALTER TABLE opinion DROP FOREIGN KEY FK_AB02B027ADA40271');
        $this->addSql(sql: 'DROP INDEX IDX_AB02B027ADA40271 ON opinion');
        $this->addSql(sql: 'ALTER TABLE opinion DROP link_id');
    }

    public function postUp(Schema $schema): void
    {
        foreach ($this->links as $link) {
            $this->connection->insert(table: 'opinion_relation', data: [
                'opinion_source' => $link['link_id'],
                'opinion_target' => $link['id'],
            ]);
        }
    }

    public function preDown(Schema $schema): void
    {
        $this->links = $this->connection->fetchAllAssociative(
            query: '
            SELECT *
            FROM opinion_relation
        '
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP TABLE opinion_relation');
        $this->addSql(sql: 'ALTER TABLE opinion ADD link_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE opinion ADD CONSTRAINT FK_AB02B027ADA40271 FOREIGN KEY (link_id) REFERENCES opinion (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_AB02B027ADA40271 ON opinion (link_id)');
    }

    public function postDown(Schema $schema): void
    {
        foreach ($this->links as $link) {
            $this->connection->update(
                table: 'opinion',
                data: ['link_id' => $link['opinion_source']],
                criteria: ['id' => $link['opinion_target']]
            );
        }
    }
}
