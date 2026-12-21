<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class Version20210610142134 extends AbstractMigration implements ContainerAwareInterface
{
    private EntityManagerInterface $entityManager;
    private UuidGenerator $uuidGenerator;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->entityManager = $container->get(id: 'doctrine')->getManager();
        $this->uuidGenerator = new UuidGenerator();
    }

    public function getDescription(): string
    {
        return 'SenderEmailDomain';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            sql: "CREATE TABLE sender_email_domain (
                id CHAR(36) NOT NULL COMMENT '(DC2Type:guid)',
                value VARCHAR(255) NOT NULL,
                service VARCHAR(255) NOT NULL,
                UNIQUE INDEX UNIQ_28B44C8F1D775834E19D9AD2 (value, service),
                PRIMARY KEY(id)
            )
            DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci`
            ENGINE = InnoDB"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sql: 'DROP TABLE sender_email_domain');
    }

    public function postUp(Schema $schema): void
    {
        $this->addDefaultSenderEmailDomain();
        $this->addCurrentSenderEmailDomainIfDifferent();
    }

    private function addDefaultSenderEmailDomain(): void
    {
        $this->addSenderEmailDomain(value: 'cap-collectif.com', service: 'mandrill');
        $this->addSenderEmailDomain(value: 'cap-collectif.com', service: 'mailjet');
    }

    private function addCurrentSenderEmailDomainIfDifferent(): void
    {
        $senderDomain = $this->getCurrentSenderEmailDomain();
        if ('cap-collectif.com' !== $senderDomain) {
            $this->addSenderEmailDomain(value: $senderDomain, service: $this->getCurrentMailer());
        }
    }

    private function addSenderEmailDomain(string $value, string $service): void
    {
        $this->connection->insert(table: 'sender_email_domain', data: [
            'id' => $this->generateUuid(),
            'value' => $value,
            'service' => $service,
        ]);
    }

    private function getCurrentSenderEmailDomain(): string
    {
        $senderEmail = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname= :keyname',
            params: ['keyname' => 'admin.mail.notifications.send_address']
        );

        return explode(separator: '@', string: (string) $senderEmail)[1];
    }

    private function getCurrentMailer(): string
    {
        return $this->connection->fetchOne(
            query: 'SELECT value FROM external_service_configuration WHERE type = :type',
            params: ['type' => 'mailer']
        );
    }

    private function generateUuid(): string
    {
        return $this->uuidGenerator->generate(em: $this->entityManager, entity: null);
    }
}
