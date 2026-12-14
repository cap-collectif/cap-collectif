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
        $active = (new Participant())->setToken(token: 'activity-migration-active');
        $proposalAuthor = (new Participant())->setToken(token: 'activity-migration-proposal');
        $mediatedVoter = (new Participant())->setToken(token: 'activity-migration-vote');
        $vocalAuthor = (new Participant())->setToken(token: 'activity-migration-vocal');
        $abandoned = (new Participant())->setToken(token: 'activity-migration-abandoned');
        $anonymized = (new Participant())->setToken(token: 'activity-migration-anonymized');
        foreach ([$active, $proposalAuthor, $mediatedVoter, $vocalAuthor, $abandoned, $anonymized] as $participant) {
            $participant->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2021-01-01'));
            $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: new \DateTime(datetime: '2022-01-02'));
            $this->entityManager->persist($participant);
        }
        $abandoned->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2026-11-19'));
        $anonymized->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2023-01-01'));
        $this->entityManager->flush();

        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'reply', data: [
            'participant_id' => $active->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'publishedAt' => '2024-02-01 12:00:00',
        ], criteria: ['id' => 'replyAnonymous1']);
        $connection->update(table: 'reply', data: [
            'participant_id' => $active->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 1,
            'publishedAt' => '2025-02-01 12:00:00',
        ], criteria: ['id' => 'replyAnonymous1bis']);
        $connection->update(table: 'reply', data: [
            'participant_id' => $abandoned->getId(),
            'completion_status' => 'MISSING_REQUIREMENTS',
            'is_draft' => 0,
        ], criteria: ['id' => 'replyAnonymous2']);

        $connection->update(table: 'proposal', data: [
            'participant_id' => $proposalAuthor->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'created_at' => '2024-02-01 12:00:00',
            'publishedAt' => null,
            'undraft_at' => '2024-03-01 12:00:00',
        ], criteria: ['id' => 'proposal1']);
        $mediatedVoteId = $connection->fetchOne(query: 'SELECT id FROM votes WHERE mediator_id IS NOT NULL LIMIT 1');
        $uncountedVoteId = $connection->fetchOne(query: 'SELECT id FROM votes WHERE mediator_id IS NULL AND proposal_id IS NOT NULL LIMIT 1');
        self::assertNotFalse($mediatedVoteId);
        self::assertNotFalse($uncountedVoteId);
        $connection->update(table: 'votes', data: [
            'participant_id' => $mediatedVoter->getId(),
            'completion_status' => 'COMPLETED',
            'is_accounted' => 1,
            'publishedAt' => '2024-04-01 12:00:00',
        ], criteria: ['id' => $mediatedVoteId]);
        $connection->update(table: 'votes', data: [
            'participant_id' => $abandoned->getId(),
            'completion_status' => 'COMPLETED',
            'is_accounted' => 0,
        ], criteria: ['id' => $uncountedVoteId]);
        $mediaId = $connection->fetchOne(query: 'SELECT id FROM media__media WHERE id NOT IN (SELECT media_id FROM vocal_contribution) LIMIT 1');
        self::assertNotFalse($mediaId);
        $connection->insert(table: 'vocal_contribution', data: [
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
        ], $connection->fetchAssociative(query: $rowAfterMigration, params: [$active->getId()]));
        $activityQuery = 'SELECT last_contributed_at FROM participant WHERE id = ?';
        self::assertSame('2024-03-01 12:00:00', $connection->fetchOne(query: $activityQuery, params: [$proposalAuthor->getId()]));
        self::assertSame('2024-04-01 12:00:00', $connection->fetchOne(query: $activityQuery, params: [$mediatedVoter->getId()]));
        self::assertSame('2024-05-01 12:00:00', $connection->fetchOne(query: $activityQuery, params: [$vocalAuthor->getId()]));
        self::assertNull($connection->fetchOne(query: $activityQuery, params: [$abandoned->getId()]));
        self::assertSame('2021-01-01 00:00:00', $connection->fetchOne(query: 'SELECT last_contributed_at FROM participant WHERE id = ?', params: [$anonymized->getId()]));
    }

    /** @dataProvider reminderDates */
    public function testPreservesNewerActivityWhenACompletedContributionExists(?string $sentAt, ?string $expectedSentAt): void
    {
        $participant = (new Participant())
            ->setToken(token: 'activity-migration-renewed')
            ->setLastContributedAt(lastContributedAt: new \DateTime(datetime: '2026-11-19 12:00:00'))
            ->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $sentAt ? new \DateTime(datetime: $sentAt) : null)
        ;
        $this->entityManager->persist($participant);
        $this->entityManager->flush();

        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'reply', data: [
            'participant_id' => $participant->getId(),
            'completion_status' => 'COMPLETED',
            'is_draft' => 0,
            'publishedAt' => '2024-02-01 12:00:00',
        ], criteria: ['id' => 'replyAnonymous1']);

        $this->migrate();

        self::assertSame([
            'last_contributed_at' => '2026-11-19 12:00:00',
            'anonymization_reminder_email_sent_at' => $expectedSentAt,
        ], $connection->fetchAssociative(
            query: 'SELECT last_contributed_at, anonymization_reminder_email_sent_at FROM participant WHERE id = ?',
            params: [$participant->getId()]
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
        $migration = new Version20261120120000(connection: $connection, logger: new NullLogger());
        $migration->up(schema: new Schema());
        foreach ($migration->getSql() as $query) {
            $connection->executeStatement(sql: $query->getStatement(), params: $query->getParameters(), types: $query->getTypes());
        }
    }
}
