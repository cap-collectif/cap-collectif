<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questionnaire;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250310132930 extends AbstractMigration implements ContainerAwareInterface
{
    private EntityManagerInterface $em;

    public function getDescription(): string
    {
        return 'move reply_anonymous fields to reply and migrate data';
    }

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->em = $container->get(id: 'doctrine')->getManager();
    }

    public function up(Schema $schema): void
    {
        $participantRepository = $this->em->getRepository(Participant::class);
        $questionnaireRepository = $this->em->getRepository(Questionnaire::class);
        $anonReplies = $this->connection->fetchAllAssociative(query: 'SELECT * FROM reply_anonymous');

        $tokens = [];
        foreach ($anonReplies as $anonReply) {
            $token = $anonReply['token'];
            if (\in_array(needle: $token, haystack: $tokens, strict: true)) {
                continue;
            }
            $participant = (new Participant())
                ->setToken(token: $token)
                ->setEmail(email: $anonReply['participant_email'])
                ->setCreatedAt(createdAt: new \DateTime(datetime: $anonReply['created_at']))
                ->setLastContributedAt(lastContributedAt: new \DateTime(datetime: $anonReply['created_at']))
            ;
            $tokens[] = $token;
            $this->em->persist($participant);
        }

        $this->em->flush();

        foreach ($anonReplies as $anonReply) {
            $token = $anonReply['token'];
            $participant = $participantRepository->findOneBy(criteria: ['token' => $token]);
            $questionnaire = $questionnaireRepository->find(id: $anonReply['questionnaire_id']);
            $this->addSql(sql: 'INSERT INTO reply (id, questionnaire_id, participant_id, created_at, private, published, updated_at, is_draft)
                                VALUES (:id, :questionnaireId, :participantId, :createdAt, :private, :published, :updatedAt, :isDraft)', params: [
                'id' => $anonReply['id'],
                'questionnaireId' => $questionnaire->getId(),
                'participantId' => $participant->getId(),
                'createdAt' => $anonReply['created_at'],
                'private' => 0,
                'published' => $anonReply['published'],
                'updatedAt' => $anonReply['updated_at'],
                'isDraft' => 0,
            ]);
        }

        $this->addSql(sql: 'UPDATE response set response.reply_id = reply_anonymous_id WHERE reply_anonymous_id IS NOT NULL AND reply_id IS NULL');
        $this->addSql(sql: 'ALTER TABLE response DROP FOREIGN KEY FK_3E7B0BFBEAFE8437');
        $this->addSql(sql: 'DROP TABLE reply_anonymous');
        $this->addSql(sql: 'DROP INDEX IDX_3E7B0BFBEAFE8437 ON response');
        $this->addSql(sql: 'ALTER TABLE response DROP reply_anonymous_id');
    }

    public function down(Schema $schema): void {}
}
