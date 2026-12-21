<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180103154719 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE site_image ADD is_social_network_thumbnail TINYINT(1) NOT NULL');
        $this->addSql(
            sql: 'ALTER TABLE site_parameter ADD is_social_network_description TINYINT(1) DEFAULT 0'
        );
        $this->addSql(sql: 'ALTER TABLE project ADD meta_description VARCHAR(160) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE theme ADD meta_description VARCHAR(160) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE step ADD meta_description VARCHAR(160) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE page ADD meta_description VARCHAR(160) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE event ADD meta_description VARCHAR(160) DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE blog_post ADD meta_description VARCHAR(160) DEFAULT NULL');

        $this->addSql(
            sql: 'ALTER TABLE page ADD cover_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE page ADD CONSTRAINT FK_140AB620922726E9 FOREIGN KEY (cover_id) REFERENCES media__media (id) ON DELETE SET NULL'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_140AB620922726E9 ON page (cover_id)');

        $this->addSql(sql: 'ALTER TABLE theme ADD custom_code LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE step ADD custom_code LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE page ADD custom_code LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE project ADD custom_code LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE event ADD custom_code LONGTEXT DEFAULT NULL');
        $this->addSql(sql: 'ALTER TABLE blog_post ADD custom_code LONGTEXT DEFAULT NULL');
    }

    public function postUp(Schema $schema): void
    {
        $this->setPosition(keyname: 'ideas.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'ideas.jumbotron.body', position: 2);
        $this->setPosition(keyname: 'ideas.content.body', position: 3);
        $this->setPosition(keyname: 'ideas.pagination', position: 4);
        $this->setPosition(keyname: 'ideas.metadescription', position: 5);
        $this->setPosition(keyname: 'ideas.customcode', position: 6);

        $this->setPosition(keyname: 'blog.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'blog.jumbotron.body', position: 2);
        $this->setPosition(keyname: 'blog.content.body', position: 3);
        $this->setPosition(keyname: 'blog.pagination.size', position: 4);
        $this->setPosition(keyname: 'blog.metadescription', position: 5);
        $this->setPosition(keyname: 'blog.customcode', position: 6);

        $this->setPosition(keyname: 'events.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'events.jumbotron.body', position: 2);
        $this->setPosition(keyname: 'events.content.body', position: 3);
        $this->setPosition(keyname: 'events.metadescription', position: 4);
        $this->setPosition(keyname: 'events.customcode', position: 5);

        $this->setPosition(keyname: 'members.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'members.jumbotron.body', position: 2);
        $this->setPosition(keyname: 'members.content.body', position: 3);
        $this->setPosition(keyname: 'members.pagination.size', position: 4);
        $this->setPosition(keyname: 'members.metadescription', position: 5);
        $this->setPosition(keyname: 'members.customcode', position: 6);

        $this->setPosition(keyname: 'contact.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'contact.jumbotron.body', position: 2);
        $this->setPosition(keyname: 'contact.content.body', position: 3);
        $this->setPosition(keyname: 'contact.content.phone_number', position: 4);
        $this->setPosition(keyname: 'admin.mail.contact', position: 5);
        $this->setPosition(keyname: 'contact.metadescription', position: 6);
        $this->setPosition(keyname: 'contact.customcode', position: 7);

        $this->setPosition(keyname: 'ideas.trashed.jumbotron.title', position: 1);
        $this->setPosition(keyname: 'ideas.trashed.content.body', position: 2);
        $this->setPosition(keyname: 'ideas_trash.metadescription', position: 3);
        $this->setPosition(keyname: 'ideas_trash.customcode', position: 4);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE site_image DROP is_social_network_thumbnail');
        $this->addSql(sql: 'ALTER TABLE site_parameter DROP is_social_network_description');
        $this->addSql(sql: 'ALTER TABLE blog_post DROP meta_description');
        $this->addSql(sql: 'ALTER TABLE event DROP meta_description');
        $this->addSql(sql: 'ALTER TABLE page DROP meta_description');
        $this->addSql(sql: 'ALTER TABLE step DROP meta_description');
        $this->addSql(sql: 'ALTER TABLE theme DROP meta_description');
        $this->addSql(sql: 'ALTER TABLE project DROP meta_description');

        $this->addSql(sql: 'ALTER TABLE page DROP FOREIGN KEY FK_140AB620922726E9');
        $this->addSql(sql: 'DROP INDEX IDX_140AB620922726E9 ON page');
        $this->addSql(sql: 'ALTER TABLE page DROP cover_id');

        $this->addSql(sql: 'ALTER TABLE blog_post DROP custom_code');
        $this->addSql(sql: 'ALTER TABLE event DROP custom_code');
        $this->addSql(sql: 'ALTER TABLE page DROP custom_code');
        $this->addSql(sql: 'ALTER TABLE project DROP custom_code');
        $this->addSql(sql: 'ALTER TABLE step DROP custom_code');
        $this->addSql(sql: 'ALTER TABLE theme DROP custom_code');
    }

    private function setPosition($keyname, $position): void
    {
        echo "-> Updating {$keyname} with position {$position} " . \PHP_EOL;
        echo $this->connection->update(
            table: 'site_parameter',
            data: ['position' => $position],
            criteria: ['keyname' => $keyname]
        ) . ' rows updated';
    }
}
