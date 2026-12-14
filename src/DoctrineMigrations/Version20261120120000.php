<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261120120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rebuild participant activity from validated contributions';
    }

    public function up(Schema $schema): void
    {
        // GREATEST returns NULL when no validated contribution can corroborate the existing date.
        $this->addSql(sql: <<<'SQL'
            UPDATE participant p
            LEFT JOIN (
                SELECT participant_id, MAX(activity_at) AS last_activity_at
                FROM (
                    SELECT participant_id,
                        GREATEST(created_at, COALESCE(publishedAt, created_at), COALESCE(undraft_at, created_at)) AS activity_at
                    FROM reply
                    WHERE participant_id IS NOT NULL AND completion_status = 'COMPLETED' AND is_draft = 0

                    UNION ALL

                    SELECT participant_id,
                        GREATEST(created_at, COALESCE(publishedAt, created_at), COALESCE(undraft_at, created_at))
                    FROM proposal
                    WHERE participant_id IS NOT NULL AND completion_status = 'COMPLETED' AND is_draft = 0

                    UNION ALL

                    SELECT participant_id, GREATEST(created_at, COALESCE(publishedAt, created_at))
                    FROM votes
                    WHERE participant_id IS NOT NULL AND completion_status = 'COMPLETED' AND is_accounted = 1

                    UNION ALL

                    SELECT participant_id, created_at
                    FROM vocal_contribution
                    WHERE participant_id IS NOT NULL AND completion_status = 'COMPLETED'
                ) qualified_activity
                GROUP BY participant_id
            ) activity ON activity.participant_id = p.id
            SET p.last_contributed_at = GREATEST(
                    COALESCE(p.last_contributed_at, activity.last_activity_at),
                    activity.last_activity_at
                ),
                p.anonymization_reminder_email_sent_at = CASE
                    WHEN p.anonymization_reminder_email_sent_at < GREATEST(
                        COALESCE(p.last_contributed_at, activity.last_activity_at),
                        activity.last_activity_at
                    ) THEN NULL
                    ELSE p.anonymization_reminder_email_sent_at
                END
            WHERE p.anonymized_at IS NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(message: 'Prior participant activity dates cannot be reconstructed.');
    }
}
