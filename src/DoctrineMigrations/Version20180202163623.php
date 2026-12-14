<?php

namespace Application\Migrations;

use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20180202163623 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE opinion ADD moderation_token VARCHAR(255)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_AB02B027AC6D46AF ON opinion (moderation_token)');
        $this->addSql(sql: 'ALTER TABLE argument ADD moderation_token VARCHAR(255)');
        $this->addSql(sql: 'CREATE UNIQUE INDEX UNIQ_D113B0AAC6D46AF ON argument (moderation_token)');
        $this->addSql(
            sql: 'ALTER TABLE step ADD moderating_on_create TINYINT(1) DEFAULT \'0\', ADD moderating_on_update TINYINT(1) DEFAULT \'0\''
        );
        $this->addSql(sql: 'ALTER TABLE opinion_version ADD moderation_token VARCHAR(255)');
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX UNIQ_52AD19DDAC6D46AF ON opinion_version (moderation_token)'
        );
    }

    public function postUp(Schema $schema): void
    {
        $tokenGenerator = new TokenGenerator();

        $this->write(message: '-> Adding moderation token for existing opinions...');
        $opinions = $this->connection->fetchAllAssociative(query: 'SELECT id from opinion');
        foreach ($opinions as $opinion) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'opinion',
                data: ['moderation_token' => $token],
                criteria: ['id' => $opinion['id']]
            );
        }

        $this->write(message: '-> Adding moderation token for existing versions...');
        $versions = $this->connection->fetchAllAssociative(query: 'SELECT id from opinion_version');
        foreach ($versions as $version) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'opinion_version',
                data: ['moderation_token' => $token],
                criteria: ['id' => $version['id']]
            );
        }

        $this->write(message: '-> Adding moderation token for existing arguments...');
        $arguments = $this->connection->fetchAllAssociative(query: 'SELECT id from argument');
        foreach ($arguments as $argument) {
            $token = $tokenGenerator->generateToken();
            $this->connection->update(
                table: 'argument',
                data: ['moderation_token' => $token],
                criteria: ['id' => $argument['id']]
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'DROP INDEX UNIQ_D113B0AAC6D46AF ON argument');
        $this->addSql(sql: 'ALTER TABLE argument DROP moderation_token');
        $this->addSql(sql: 'DROP INDEX UNIQ_AB02B027AC6D46AF ON opinion');
        $this->addSql(sql: 'ALTER TABLE opinion DROP moderation_token');
        $this->addSql(sql: 'DROP INDEX UNIQ_52AD19DDAC6D46AF ON opinion_version');
        $this->addSql(sql: 'ALTER TABLE opinion_version DROP moderation_token');
        $this->addSql(sql: 'ALTER TABLE step DROP moderating_on_create, DROP moderating_on_update');
    }
}
