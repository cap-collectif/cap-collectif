<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\AppBundle\Entity\SiteParameter;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190320141742 extends AbstractMigration implements ContainerAwareInterface
{
    private $container;
    private $generator;
    private $em;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->em = $container->get(id: 'doctrine')->getManager();
        $this->generator = new UuidGenerator();
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE contact_form (id CHAR(36) NOT NULL COMMENT \'(DC2Type:guid)\', email VARCHAR(255) NOT NULL, interlocutor VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE UTF8_unicode_ci ENGINE = InnoDB'
        );
    }

    public function postUp(Schema $schema): void
    {
        $contactBody = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname = :keyname',
            params: ['keyname' => 'contact.content.body']
        );

        $contactMail = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname = :keyname',
            params: ['keyname' => 'admin.mail.contact']
        );

        $date = (new \DateTime())->format(format: 'Y-m-d H:i:s');

        $contactTitle = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname = :keyname',
            params: ['keyname' => 'contact.title']
        );
        if (!$contactTitle) {
            $this->connection->insert(table: 'site_parameter', data: [
                'keyname' => 'contact.title',
                'value' => 'Contact',
                'created_at' => $date,
                'updated_at' => $date,
                'is_enabled' => 1,
                'type' => SiteParameter::TYPE_SIMPLE_TEXT,
                'category' => 'pages.contact',
                'position' => 2,
            ]);
        }

        if ($contactBody && $contactMail) {
            $uuid = $this->generator->generate($this->em, null);
            $this->connection->insert(table: 'contact_form', data: [
                'id' => $uuid,
                'title' => 'Contact',
                'body' => $contactBody,
                'email' => $contactMail,
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DROP TABLE contact_form');
    }
}
