<?php

namespace Capco\DoctrineMigrations;

use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class IdToUuidMigration extends AbstractMigration implements ContainerAwareInterface
{
    protected EntityManagerInterface $em;

    /** @var array<int|string, mixed> */
    protected array $idToUuidMap = [];
    protected UuidGenerator $generator;
    protected AbstractSchemaManager $schemaManager;

    /** @var array{table: string, key: string, tmpKey: string, nullable: bool, name: string, primaryKey: string[], onDelete?: string}[] */
    protected array $fks;
    protected string $table;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->em = $container->get(id: 'doctrine')->getManager();
        $this->connection = $this->em->getConnection();
        $this->schemaManager = $this->connection->getSchemaManager();
        $this->generator = new UuidGenerator();
    }

    public function up(Schema $schema): void {}

    public function migrate(string $tableName, string $uuidColumnName = '__uuid__'): void
    {
        $this->write(message: 'Migrating ' . $tableName . '.id to UUIDs...');
        $this->prepare(tableName: $tableName);
        $this->addUuidFields(uuidColumnName: $uuidColumnName);
        $this->generateUuidsToReplaceIds(uuidColumnName: $uuidColumnName);
        $this->addThoseUuidsToTablesWithFK();
        $this->deletePreviousFKs();
        $this->renameNewFKsToPreviousNames();
        $this->dropIdPrimaryKeyAndSetUuidToPrimaryKey(uuidColumnName: $uuidColumnName);
        $this->restoreConstraintsAndIndexes();
        $this->write(message: 'Successfully migrated ' . $tableName . '.id to UUIDs!');
    }

    public function down(Schema $schema): void {}

    private function isForeignKeyNullable(Table $table, string $key): bool
    {
        foreach ($table->getColumns() as $column) {
            if ($column->getName() === $key) {
                return !$column->getNotnull();
            }
        }

        throw new \Exception(message: 'Unable to find ' . $key . 'in ' . $table);
    }

    private function prepare(string $tableName): void
    {
        $this->table = $tableName;
        $this->fks = [];
        $this->idToUuidMap = [];

        foreach ($this->schemaManager->listTables() as $table) {
            $foreignKeys = $this->schemaManager->listTableForeignKeys(table: $table->getName());
            foreach ($foreignKeys as $foreignKey) {
                $key = $foreignKey->getColumns()[0];
                if ($foreignKey->getForeignTableName() === $this->table) {
                    $fk = [
                        'table' => $table->getName(),
                        'key' => $key,
                        'tmpKey' => $key . '_to_uuid',
                        'nullable' => $this->isForeignKeyNullable(table: $table, key: $key),
                        'name' => $foreignKey->getName(),
                        'primaryKey' => $table->getPrimaryKeyColumns(),
                    ];
                    if ($foreignKey->onDelete()) {
                        $fk['onDelete'] = $foreignKey->onDelete();
                    }
                    $this->fks[] = $fk;
                }
            }
        }
        if (\count(value: $this->fks) > 0) {
            $this->write(message: '-> Detected the following foreign keys :');
            foreach ($this->fks as $fk) {
                $this->write(message: '  * ' . $fk['table'] . '.' . $fk['key']);
            }

            return;
        }
        $this->write(message: '-> 0 foreign key detected.');
    }

    private function addUuidFields(string $uuidColumnName): void
    {
        $this->connection->executeQuery(sql: 'ALTER TABLE ' . $this->table . " ADD {$uuidColumnName} CHAR(36) COMMENT '(DC2Type:guid)' FIRST");
        foreach ($this->fks as $fk) {
            $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' ADD ' . $fk['tmpKey'] . ' CHAR(36) COMMENT \'(DC2Type:guid)\'');
        }
    }

    private function generateUuidsToReplaceIds(string $uuidColumnName): void
    {
        $fetchs = $this->connection->fetchAll(sql: 'SELECT id from ' . $this->table);
        if (\count(value: $fetchs) > 0) {
            $this->write(message: '-> Generating ' . \count(value: $fetchs) . ' UUID(s)...');
            foreach ($fetchs as $fetch) {
                $id = $fetch['id'];
                $uuid = $this->generator->generate(em: $this->em, entity: null);
                $this->idToUuidMap[$id] = $uuid;
                $this->connection->update(table: $this->table, data: [$uuidColumnName => $uuid], criteria: ['id' => $id]);
            }
        }
    }

    private function addThoseUuidsToTablesWithFK(): void
    {
        if (0 === \count(value: $this->fks)) {
            return;
        }
        $this->write(message: '-> Adding UUIDs to tables with foreign keys...');
        foreach ($this->fks as $fk) {
            $selectPk = implode(separator: ',', array: $fk['primaryKey']);
            $fetchs = $this->connection->fetchAll(sql: 'SELECT ' . $selectPk . ', ' . $fk['key'] . ' FROM ' . $fk['table']);
            if (\count(value: $fetchs) > 0) {
                $this->write(message: '  * Adding ' . \count(value: $fetchs) . ' UUIDs to "' . $fk['table'] . '.' . $fk['key'] . '"...');
                foreach ($fetchs as $fetch) {
                    // do something when the value of foreign key is not null
                    if ($fetch[$fk['key']]) {
                        $queryPk = array_flip(array: $fk['primaryKey']);
                        foreach ($queryPk as $key => $value) {
                            $queryPk[$key] = $fetch[$key];
                        }
                        $this->connection->update(
                            table: $fk['table'],
                            data: [$fk['tmpKey'] => $this->idToUuidMap[$fetch[$fk['key']]]],
                            criteria: $queryPk
                        );
                    }
                }
            }
        }
    }

    private function deletePreviousFKs(): void
    {
        $this->write(message: '-> Deleting previous id foreign keys...');
        foreach ($this->fks as $fk) {
            if (isset($fk['primaryKey'])) {
                try {
                    // drop primary key if not already dropped
                    $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' DROP PRIMARY KEY');
                } catch (\Exception) {
                }
            }
            $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' DROP FOREIGN KEY ' . $fk['name']);
            $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' DROP COLUMN ' . $fk['key']);
        }
    }

    private function renameNewFKsToPreviousNames(): void
    {
        $this->write(message: '-> Renaming temporary uuid foreign keys to previous foreign keys names...');
        foreach ($this->fks as $fk) {
            $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' CHANGE ' . $fk['tmpKey'] . ' ' . $fk['key'] . ' CHAR(36) ' . ($fk['nullable'] ? '' : 'NOT NULL ') . 'COMMENT \'(DC2Type:guid)\'');
        }
    }

    private function dropIdPrimaryKeyAndSetUuidToPrimaryKey(string $uuidColumnName): void
    {
        $this->write(message: '-> Creating the uuid primary key...');
        $this->connection->executeQuery(sql: 'ALTER TABLE ' . $this->table . ' DROP PRIMARY KEY, DROP COLUMN id');
        $this->connection->executeQuery(sql: 'ALTER TABLE ' . $this->table . " CHANGE {$uuidColumnName} id CHAR(36) NOT NULL COMMENT '(DC2Type:guid)'");
        $this->connection->executeQuery(sql: 'ALTER TABLE ' . $this->table . ' ADD PRIMARY KEY (id)');
    }

    private function restoreConstraintsAndIndexes(): void
    {
        foreach ($this->fks as $fk) {
            if (isset($fk['primaryKey'])) {
                try {
                    // restore primary key if not already restored
                    $this->connection->executeQuery(sql: 'ALTER TABLE ' . $fk['table'] . ' ADD PRIMARY KEY (' . implode(separator: ',', array: $fk['primaryKey']) . ')');
                } catch (\Exception) {
                }
            }
            $this->connection->executeQuery(
                sql: 'ALTER TABLE ' . $fk['table'] . ' ADD CONSTRAINT ' . $fk['name'] . ' FOREIGN KEY (' . $fk['key'] . ') REFERENCES ' . $this->table . ' (id)'
                . (isset($fk['onDelete']) ? ' ON DELETE ' . $fk['onDelete'] : '')
            );
            $this->connection->executeQuery(sql: 'CREATE INDEX ' . str_replace(search: 'FK_', replace: 'IDX_', subject: $fk['name']) . ' ON ' . $fk['table'] . ' (' . $fk['key'] . ')');
        }
    }
}
