<?php

namespace Application\Migrations;

use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20171122175657 extends AbstractMigration implements ContainerAwareInterface
{
    private $em;
    private $generator;

    public function setContainer(?ContainerInterface $container = null)
    {
        $this->em = $container->get(id: 'doctrine')->getManager();
        $this->generator = new UuidGenerator();
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE user_notifications_configuration (id CHAR(36) NOT NULL COMMENT \'(DC2Type:guid)\', unsubscribe_token VARCHAR(255) NOT NULL, on_proposal_comment_mail TINYINT(1) DEFAULT \'1\' NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE fos_user ADD notifications_configuration_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE fos_user ADD CONSTRAINT FK_957A6479580B13B7 FOREIGN KEY (notifications_configuration_id) REFERENCES user_notifications_configuration (id)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX UNIQ_957A6479580B13B7 ON fos_user (notifications_configuration_id)'
        );
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX UNIQ_AAEA4B03E0674361 ON user_notifications_configuration (unsubscribe_token)'
        );
    }

    public function postUp(Schema $schema): void
    {
        $tokenGenerator = new TokenGenerator();

        echo '-> Adding user notifications for existing users...' . \PHP_EOL;
        $users = $this->connection->fetchAllAssociative(
            query: 'SELECT id, notifications_configuration_id from fos_user'
        );
        foreach ($users as $user) {
            if (!$user['notifications_configuration_id']) {
                $uuid = $this->generator->generate($this->em, null);
                $this->connection->insert(table: 'user_notifications_configuration', data: [
                    'id' => $uuid,
                    'on_proposal_comment_mail' => 1,
                    'unsubscribe_token' => $tokenGenerator->generateToken(),
                ]);
                $this->connection->update(
                    table: 'fos_user',
                    data: ['notifications_configuration_id' => $uuid],
                    criteria: ['id' => $user['id']]
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'ALTER TABLE fos_user DROP FOREIGN KEY FK_957A6479580B13B7');
        $this->addSql(sql: 'DROP TABLE user_notifications_configuration');
        $this->addSql(sql: 'DROP INDEX UNIQ_AAEA4B03E0674361 ON user_notifications_configuration');
        $this->addSql(sql: 'DROP INDEX UNIQ_957A6479580B13B7 ON fos_user');
        $this->addSql(sql: 'ALTER TABLE fos_user DROP notifications_configuration_id');
    }
}
