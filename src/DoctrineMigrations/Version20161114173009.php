<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20161114173009 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE project_type (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, slug LONGTEXT NOT NULL, color VARCHAR(25) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(sql: 'ALTER TABLE project ADD project_type_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE535280F6 FOREIGN KEY (project_type_id) REFERENCES project_type (id)'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_2FB3D0EE535280F6 ON project (project_type_id)');
    }

    public function postUp(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.callForProject')
            ->setParameter(key: 1, value: 'call-for-projects')
            ->setParameter(key: 2, value: '#d9534f')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'global.consultation')
            ->setParameter(key: 1, value: 'consultation')
            ->setParameter(key: 2, value: '#337ab7')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.interpellation')
            ->setParameter(key: 1, value: 'interpellation')
            ->setParameter(key: 2, value: '#5cb85c')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.participatoryBudgeting')
            ->setParameter(key: 1, value: 'participatory-budgeting')
            ->setParameter(key: 2, value: '#5bc0de')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.petition')
            ->setParameter(key: 1, value: 'petition')
            ->setParameter(key: 2, value: '#f0ad4e')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.publicInquiry')
            ->setParameter(key: 1, value: 'public-inquiry')
            ->setParameter(key: 2, value: '#337ab7')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'global.questionnaire')
            ->setParameter(key: 1, value: 'questionnaire')
            ->setParameter(key: 2, value: '#999999')
            ->execute()
        ;
        $this->connection
            ->createQueryBuilder()
            ->insert(insert: 'project_type')
            ->values(values: ['title' => '?', 'slug' => '?', 'color' => '?'])
            ->setParameter(key: 0, value: 'project.types.suggestionBox')
            ->setParameter(key: 1, value: 'suggestion-box')
            ->setParameter(key: 2, value: '#f0ad4e')
            ->execute()
        ;
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE535280F6');
        $this->addSql(sql: 'DROP TABLE project_type');
        $this->addSql(sql: 'DROP INDEX IDX_2FB3D0EE535280F6 ON project');
        $this->addSql(sql: 'ALTER TABLE project DROP project_type_id');
    }
}
