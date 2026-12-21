<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220905103557 extends AbstractMigration implements ContainerAwareInterface
{
    private EntityManagerInterface $em;
    private UuidGenerator $generator;
    private TokenGenerator $tokenGenerator;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->em = $container->get(id: 'doctrine')->getManager();
        $this->tokenGenerator = new TokenGenerator();
        $this->connection = $this->em->getConnection();
        $this->generator = new UuidGenerator();
    }

    public function getDescription(): string
    {
        return 'add proposal_analysis to comment table / migrate existing proposal_analysis comment to comment table';
    }

    public function postUp(Schema $schema): void
    {
        $rows = $this->connection->fetchAll(sql: 'SELECT updated_by, comment from proposal_analysis WHERE comment IS NOT NULL');
        if (\count(value: $rows) > 0) {
            foreach ($rows as $row) {
                $uuid = $this->generator->generate(em: $this->em, entity: null);
                $token = $this->tokenGenerator->generateToken();
                $createdAt = $row['created_at'] ?? (new \DateTime(datetime: 'now'))->format(format: 'Y-m-d h:i:s');

                $this->connection->insert(table: 'comment', data: [
                    'id' => $uuid,
                    'author_id' => $row['updated_by'],
                    'body' => $row['comment'],
                    'objectType' => 'analysis',
                    'updated_at' => $createdAt,
                    'created_at' => $createdAt,
                    'pinned' => '1',
                    'publishedAt' => $createdAt,
                    'published' => '1',
                    'moderation_token' => $token,
                ]);
            }
        }
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(
            sql: 'ALTER TABLE comment ADD proposal_analysis CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:guid)\''
        );
        $this->addSql(
            sql: 'ALTER TABLE comment ADD CONSTRAINT FK_9474526CE168FB18 FOREIGN KEY (proposal_analysis) REFERENCES proposal_analysis (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_9474526CE168FB18 ON comment (proposal_analysis)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(sql: 'ALTER TABLE comment DROP FOREIGN KEY FK_9474526CE168FB18');
        $this->addSql(sql: 'DROP INDEX IDX_9474526CE168FB18 ON comment');
        $this->addSql(sql: 'ALTER TABLE comment DROP proposal_analysis');
    }
}
