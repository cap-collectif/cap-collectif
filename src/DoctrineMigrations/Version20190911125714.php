<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190911125714 extends AbstractMigration implements ContainerAwareInterface
{
    private $translator;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->translator = $container->get(id: 'translator');
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE contact_form CHANGE interlocutor interlocutor VARCHAR(255) DEFAULT NULL'
        );
        $this->addSql(
            sql: 'UPDATE contact_form SET confidentiality = concat(:beforeText, interlocutor, :afterText) WHERE interlocutor IS NOT NULL AND interlocutor <> \'\'',
            params: [
                'beforeText' => $this->translator->trans(
                    'information-for-the-contact-form-1',
                    [],
                    'CapcoAppBundle'
                ),
                'afterText' => $this->translator->trans(
                    'information-for-the-contact-form-2',
                    [],
                    'CapcoAppBundle'
                ),
            ],
            types: [ParameterType::STRING, ParameterType::STRING]
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'ALTER TABLE contact_form CHANGE interlocutor interlocutor VARCHAR(255) NOT NULL COLLATE utf8_unicode_ci'
        );
        $this->addSql(
            sql: 'UPDATE contact_form SET confidentiality = NULL WHERE interlocutor IS NOT NULL AND interlocutor <> \'\''
        );
    }
}
