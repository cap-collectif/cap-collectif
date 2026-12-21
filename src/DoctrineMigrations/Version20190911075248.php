<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20190911075248 extends AbstractMigration implements ContainerAwareInterface
{
    /**
     * @var ContainerInterface
     */
    private $container;

    public function postUp(Schema $schema): void
    {
        //       The data processing is no longer needed and it is causing bug in #16532 when adding new fields

        //        echo "-> Adding consultations slug...\n";
        //
        //        foreach ($consultations as $consultation) {
        //            $consultation->setSlug(null); // Allows Gedmo to regenerate itself the slugs
        //        }
        //        $em->flush();
        //        echo '-> Finished adding consultations slug' . \PHP_EOL;
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation ADD slug VARCHAR(255) NOT NULL');
        $this->addSql(sql: 'DROP INDEX consultation_position_unique ON consultation');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(sql: 'ALTER TABLE consultation DROP slug');
        $this->addSql(
            sql: 'CREATE UNIQUE INDEX consultation_position_unique ON consultation (step_id, position)'
        );
    }

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->container = $container;
    }
}
