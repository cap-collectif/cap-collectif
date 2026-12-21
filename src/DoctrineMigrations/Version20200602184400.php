<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class Version20200602184400 extends AbstractMigration implements ContainerAwareInterface
{
    private $entityManager;
    private $uuidGenerator;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->entityManager = $container->get(id: 'doctrine')->getManager();
        $this->uuidGenerator = new UuidGenerator();
    }

    public function getDescription(): string
    {
        return 'Remove deprecated global.locale parameter';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'DELETE FROM site_parameter WHERE keyname="global.locale"');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: $this->generateInsertSql(
                locale: $this->connection->fetchOne(query: 'SELECT code FROM locale WHERE is_default=1', params: [], types: 0)
            )
        );
    }

    private function generateInsertSql(string $locale): string
    {
        return 'INSERT INTO site_parameter '
            . '(id, value, keyname, is_enabled, is_social_network_description, position, type, category)'
            . " VALUES ('"
            . $this->generateUuid()
            . "', '"
            . $locale
            . "', 'global.locale', 1, 0, 1, '9', 'settings.global')";
    }

    private function generateUuid(): string
    {
        return $this->uuidGenerator->generate($this->entityManager, null);
    }
}
