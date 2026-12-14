<?php

namespace Application\Migrations;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150218164337 extends AbstractMigration implements ContainerAwareInterface
{
    private $container;

    /**
     * Sets the Container.
     *
     * @param null|ContainerInterface $container A ContainerInterface instance or null
     *
     * @api
     */
    public function setContainer(?ContainerInterface $container = null)
    {
        $this->container = $container;
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE event (id INT AUTO_INCREMENT NOT NULL, media_id INT DEFAULT NULL, theme_id INT DEFAULT NULL, author_id INT DEFAULT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, startAt DATETIME NOT NULL, endAt DATETIME NOT NULL, is_enabled TINYINT(1) NOT NULL, zipCode INT DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, nbAddress INT DEFAULT NULL, nameAddress VARCHAR(255) DEFAULT NULL, link VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_3BAE0AA7EA9FDD75 (media_id), INDEX IDX_3BAE0AA759027487 (theme_id), INDEX IDX_3BAE0AA7F675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7EA9FDD75 FOREIGN KEY (media_id) REFERENCES media__media (id) ON DELETE SET NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA759027487 FOREIGN KEY (theme_id) REFERENCES theme (id)'
        );
        $this->addSql(
            sql: 'ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7F675F31B FOREIGN KEY (author_id) REFERENCES fos_user (id)'
        );
        $this->addSql(sql: 'ALTER TABLE theme_consultation DROP PRIMARY KEY');
        $this->addSql(sql: 'ALTER TABLE theme_consultation ADD PRIMARY KEY (consultation_id, theme_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP TABLE event');
        $this->addSql(sql: 'ALTER TABLE theme_consultation DROP PRIMARY KEY');
        $this->addSql(sql: 'ALTER TABLE theme_consultation ADD PRIMARY KEY (theme_id, consultation_id)');
    }

    public function postUp(Schema $schema): void
    {
        $toggleManager = $this->container->get(Manager::class);
        $toggleManager->activate('calendar');

        $date = new \DateTime();
        $created = $date->format(format: 'Y-m-d H:i:s');
        $updated = $created;

        $newParameters = [
            [
                'events.jumbotron.title',
                'Titre de la page "Liste des événements"',
                'Événements',
                301,
                SiteParameter::$types['rich_text'],
                true,
                $created,
                $updated,
            ],
            [
                'events.jumbotron.body',
                'Accroche de la page "Liste des événements"',
                '',
                302,
                SiteParameter::$types['rich_text'],
                true,
                $created,
                $updated,
            ],
            [
                'events.content.body',
                'Description de la page "Liste des événements"',
                '',
                303,
                SiteParameter::$types['rich_text'],
                true,
                $created,
                $updated,
            ],
        ];

        foreach ($newParameters as $values) {
            $paramId = $this->connection->fetchOne(
                query: 'SELECT id FROM site_parameter WHERE keyname = :keyname',
                params: ['keyname' => $values[0]]
            );
            if (!$paramId) {
                $this->connection->executeQuery(
                    sql: 'INSERT INTO site_parameter (keyname, title, value, position, type, is_enabled, updated_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    params: $values
                );
            }
        }

        $menuId = $this->connection->fetchOne(query: 'SELECT id FROM menu WHERE type = 1');

        if (!$menuId) {
            $this->connection->insert(table: 'menu', data: ['type' => 1]);
            $menuId = $this->connection->lastInsertId();
        }

        $newMenuValues = [
            'Événements',
            'event',
            1,
            0,
            0,
            3,
            null,
            $menuId,
            'calendar',
            $created,
            $updated,
        ];

        $menuItemId = $this->connection->fetchOne(
            query: 'SELECT id FROM menu_item WHERE link = :link AND is_deletable = :deletable',
            params: ['link' => $newMenuValues[1], 'deletable' => $newMenuValues[3]]
        );
        if (!$menuItemId) {
            $this->connection->executeQuery(
                sql: 'INSERT INTO menu_item (title, link, is_enabled, is_deletable, isFullyModifiable, position, parent_id, menu_id, associated_features, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                params: $newMenuValues
            );
        }
    }

    public function postDown(Schema $schema): void
    {
        $toggleManager = $this->container->get(Manager::class);
        $toggleManager->deactivate('calendar');

        $newParameters = [
            ['events.jumbotron.title'],
            ['events.jumbotron.body'],
            ['events.content.body'],
        ];

        $newMenu = [['event']];

        foreach ($newParameters as $values) {
            $this->connection->executeQuery(
                sql: 'DELETE FROM site_parameter WHERE keyname = ?',
                params: $values
            );
        }

        foreach ($newMenu as $values) {
            $this->connection->executeQuery(sql: 'DELETE FROM menu_item WHERE link = ?', params: $values);
        }
    }
}
