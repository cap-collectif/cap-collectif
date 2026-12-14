<?php

namespace Capco\AppBundle\MigrationHelper;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

abstract class AbstractTranslationMigration extends AbstractMigration implements ContainerAwareInterface
{
    protected static $entities = [];
    protected static $translations;

    protected $entityManager;

    public function setContainer(?ContainerInterface $container = null)
    {
        $this->entityManager = $container->get(id: 'doctrine')->getManager();
    }

    public function preUp(Schema $schema): void
    {
        self::$entities = $this->connection->fetchAll(sql: 'SELECT * from ' . $this->getEntityTable());
    }

    public function postUp(Schema $schema): void
    {
        $generator = new UuidGenerator();
        $locale = $this->connection->fetchColumn(sql: 'SELECT code FROM locale WHERE is_default = TRUE');
        foreach (self::$entities as $entity) {
            $dataToInsert = [
                'id' => $generator->generate(em: $this->entityManager, entity: null),
                'translatable_id' => $entity['id'],
                'locale' => $locale,
            ];
            foreach ($this->getFieldsToTranslate() as $fieldName) {
                $dataToInsert[$fieldName] = $entity[$fieldName];
            }
            $this->connection->insert(table: $this->getTranslationTable(), data: $dataToInsert);
        }
    }

    public function preDown(Schema $schema): void
    {
        $locale = $this->connection->fetchColumn(sql: 'SELECT code FROM locale WHERE is_default = TRUE');
        self::$translations = $this->connection->fetchAll(
            sql: 'SELECT * FROM ' . $this->getTranslationTable() . " WHERE locale = '" . $locale . "'"
        );
    }

    public function postDown(Schema $schema): void
    {
        foreach (self::$translations as $translation) {
            $fieldsToUpdate = [];
            foreach ($this->getFieldsToTranslate() as $fieldName) {
                $fieldsToUpdate[$fieldName] = $translation[$fieldName];
            }
            $this->connection->update(table: $this->getEntityTable(), data: $fieldsToUpdate, criteria: [
                'id' => $translation['translatable_id'],
            ]);
        }
    }

    abstract public function getEntityTable(): string;

    abstract public function getTranslationTable(): string;

    abstract public function getFieldsToTranslate(): array;
}
