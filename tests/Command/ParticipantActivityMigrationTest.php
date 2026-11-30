<?php

namespace Capco\Tests\Command;

use Application\Migrations\Version20261120120000;
use Capco\AppBundle\Entity\Participant;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Executes the migration SQL against the test database and checks persisted activity.
 */
final class ParticipantActivityMigrationTest extends DatabaseCommandTestCase
{
    public function testRebuildsActivityOnlyFromQualifiedContributions(): void
    {
        $active = (new Participant())->setToken('activity-migration-active');
        $proposalAuthor = (new Participant())->setToken('activity-migration-proposal');
        $mediatedVoter = (new Participant())->setToken('activity-migration-vote');
        $vocalAuthor = (new Participant())->setToken('activity-migration-vocal');
        $abandoned = (new Participant())->setToken('activity-migration-abandoned');
        $anonymized = (new Participant())->setToken('activity-migration-anonymized');
        foreach ([$active, $proposalAuthor, $mediatedVoter, $vocalAuthor, $abandoned, $anonymized] as $participant) {
            $participant->setLastContributedAt(new \DateTime('2021-01-01'));
            $participant->setAnonymizationReminderEmailSentAt(new \DateTime('2022-01-02'));
            $this->entityManager->persist($participant);
        }
        $abandoned->setLastContributedAt(new \DateTime('2026-11-19'));
        $anonymized->setAnonymizedAt(new \DateTime('2023-01-01'));
        $this->entityManager->flush();

        $connection = $this->entityManager->getConnection();
        $connection->update('reply', [
            'participant_id' => $active->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'publishedAt' => '2024-02-01 12:00:00',
        ], ['id' => 'replyAnonymous1']);
        $connection->update('reply', [
            'participant_id' => $active->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 1,
            'publishedAt' => '2025-02-01 12:00:00',
        ], ['id' => 'replyAnonymous1bis']);
        $connection->update('reply', [
            'participant_id' => $abandoned->getId(),
            'completion_status' => 'MISSING_REQUIREMENTS',
            'is_draft' => 0,
        ], ['id' => 'replyAnonymous2']);

        $connection->update('proposal', [
            'participant_id' => $proposalAuthor->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'created_at' => '2024-02-01 12:00:00',
            'publishedAt' => null,
            'undraft_at' => '2024-03-01 12:00:00',
        ], ['id' => 'proposal1']);
        $mediatedVoteId = $connection->fetchOne('SELECT id FROM votes WHERE mediator_id IS NOT NULL LIMIT 1');
        $uncountedVoteId = $connection->fetchOne('SELECT id FROM votes WHERE mediator_id IS NULL AND proposal_id IS NOT NULL LIMIT 1');
        self::assertNotFalse($mediatedVoteId);
        self::assertNotFalse($uncountedVoteId);
        $connection->update('votes', [
            'participant_id' => $mediatedVoter->getId(),
            'completion_status' => 'COMPLETED',
            'is_accounted' => 1,
            'publishedAt' => '2024-04-01 12:00:00',
        ], ['id' => $mediatedVoteId]);
        $connection->update('votes', [
            'participant_id' => $abandoned->getId(),
            'completion_status' => 'COMPLETED',
            'is_accounted' => 0,
        ], ['id' => $uncountedVoteId]);
        $mediaId = $connection->fetchOne('SELECT id FROM media__media WHERE id NOT IN (SELECT media_id FROM vocal_contribution) LIMIT 1');
        self::assertNotFalse($mediaId);
        $connection->insert('vocal_contribution', [
            'id' => 'activity-migration-vocal',
            'media_id' => $mediaId,
            'participant_id' => $vocalAuthor->getId(),
            'completion_status' => 'COMPLETED',
            'created_at' => '2024-05-01 12:00:00',
        ]);

        $this->migrate();

        $rowAfterMigration = 'SELECT last_contributed_at, anonymization_reminder_email_sent_at FROM participant WHERE id = ?';
        self::assertSame([
            'last_contributed_at' => '2024-02-01 12:00:00',
            'anonymization_reminder_email_sent_at' => null,
        ], $connection->fetchAssociative($rowAfterMigration, [$active->getId()]));
        $activityQuery = 'SELECT last_contributed_at FROM participant WHERE id = ?';
        self::assertSame('2024-03-01 12:00:00', $connection->fetchOne($activityQuery, [$proposalAuthor->getId()]));
        self::assertSame('2024-04-01 12:00:00', $connection->fetchOne($activityQuery, [$mediatedVoter->getId()]));
        self::assertSame('2024-05-01 12:00:00', $connection->fetchOne($activityQuery, [$vocalAuthor->getId()]));
        self::assertNull($connection->fetchOne($activityQuery, [$abandoned->getId()]));
        self::assertSame('2021-01-01 00:00:00', $connection->fetchOne('SELECT last_contributed_at FROM participant WHERE id = ?', [$anonymized->getId()]));
    }

    /** @dataProvider reminderDates */
    public function testPreservesNewerActivityWhenACompletedContributionExists(?string $sentAt, ?string $expectedSentAt): void
    {
        $participant = (new Participant())
            ->setToken('activity-migration-renewed')
            ->setLastContributedAt(new \DateTime('2026-11-19 12:00:00'))
            ->setAnonymizationReminderEmailSentAt($sentAt ? new \DateTime($sentAt) : null)
        ;
        $this->entityManager->persist($participant);
        $this->entityManager->flush();

        $connection = $this->entityManager->getConnection();
        $connection->update('reply', [
            'participant_id' => $participant->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'publishedAt' => '2024-02-01 12:00:00',
        ], ['id' => 'replyAnonymous1']);

        $this->migrate();

        self::assertSame([
            'last_contributed_at' => '2026-11-19 12:00:00',
            'anonymization_reminder_email_sent_at' => $expectedSentAt,
        ], $connection->fetchAssociative(
            'SELECT last_contributed_at, anonymization_reminder_email_sent_at FROM participant WHERE id = ?',
            [$participant->getId()]
        ));
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function reminderDates(): iterable
    {
        yield 'retention link already reset the reminder' => [null, null];

        yield 'reminder predates the renewed activity' => ['2025-01-10 12:00:00', null];

        yield 'reminder follows the renewed activity' => ['2026-11-20 12:00:00', '2026-11-20 12:00:00'];
    }

    private function migrate(): void
    {
        require_once __DIR__ . '/../../src/DoctrineMigrations/Version20261120120000.php';
        $connection = $this->entityManager->getConnection();
        $migration = new Version20261120120000($connection, new NullLogger());
        $migration->up(new Schema());
        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }
}
