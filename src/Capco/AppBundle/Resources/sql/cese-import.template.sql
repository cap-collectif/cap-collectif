-- CESE petition and signature import. Execute in MariaDB batch mode without --force.
-- Reindex the project ID reported at the end after a successful import.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @cese_previous_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION';
SET @cese_lock_name = CONCAT('cese-import:', LEFT(SHA2(DATABASE(), 256), 40));

-- A failed precondition raises a duplicate-key error with the failed check as its key.
CREATE TEMPORARY TABLE cese_import_checks (
    check_name VARCHAR(80) PRIMARY KEY
) ENGINE=InnoDB;
INSERT INTO cese_import_checks VALUES
    ('CESE import lock unavailable'),
    ('Invalid cese_admin_id (need an enabled administrator)'),
    ('Invalid cese_collect_step_id (need a collect step with a form)'),
    ('CESE petitions already exist in another collect step'),
    ('CESE petitions already exist in another import mode'),
    ('A CESE synthetic email or account ID is already in use'),
    ('Expected one CESE status: Receuil de signatures en cours'),
    ('Expected one CESE status: Rejetée (seuil non atteint)'),
    ('A CESE author account could not be resolved'),
    ('A CESE signature could not be linked to a vote');

INSERT INTO cese_import_checks
SELECT 'CESE import lock unavailable' FROM DUAL WHERE COALESCE(GET_LOCK(@cese_lock_name, 30), 0) <> 1;

START TRANSACTION;
SET @cese_response_author_id = (
    SELECT id
    FROM fos_user
    WHERE id = TRIM(CONVERT({{ADMIN_ID}} USING utf8mb4)) COLLATE utf8mb4_unicode_ci
      AND enabled = 1 AND locked = 0 AND deleted_account_at IS NULL AND anonymized_at IS NULL
      AND (roles LIKE '%"ROLE_ADMIN"%' OR roles LIKE '%"ROLE_SUPER_ADMIN"%')
);
INSERT INTO cese_import_checks
SELECT 'Invalid cese_admin_id (need an enabled administrator)' FROM DUAL WHERE @cese_response_author_id IS NULL;

SET @cese_step_id = NULL;
SET @cese_form_id = NULL;
SET @cese_project_id = NULL;
SELECT st.id, f.id, project_step.project_id
INTO @cese_step_id, @cese_form_id, @cese_project_id
FROM step st
JOIN proposal_form f ON f.step_id = st.id
JOIN project_abstractstep project_step ON project_step.step_id = st.id
WHERE st.id = TRIM(CONVERT({{COLLECT_STEP_ID}} USING utf8mb4)) COLLATE utf8mb4_unicode_ci
  AND st.step_type = 'collect'
FOR UPDATE;

INSERT INTO cese_import_checks
SELECT 'Invalid cese_collect_step_id (need a collect step with a form)' FROM DUAL
WHERE @cese_form_id IS NULL;

-- The destination step must already have the two displayed CESE statuses.
SELECT IF(COUNT(*) = 1, MIN(id), NULL) INTO @cese_open_status_id
FROM status WHERE step_id = @cese_step_id AND BINARY name = 'Receuil de signatures en cours';
SELECT IF(COUNT(*) = 1, MIN(id), NULL) INTO @cese_rejected_status_id
FROM status WHERE step_id = @cese_step_id AND BINARY name = 'Rejetée (seuil non atteint)';

INSERT INTO cese_import_checks
SELECT 'Expected one CESE status: Receuil de signatures en cours' FROM DUAL WHERE @cese_open_status_id IS NULL;
INSERT INTO cese_import_checks
SELECT 'Expected one CESE status: Rejetée (seuil non atteint)' FROM DUAL WHERE @cese_rejected_status_id IS NULL;

SET @cese_imported_at = UTC_TIMESTAMP();

CREATE TEMPORARY TABLE cese_petitions (
    id CHAR(36) PRIMARY KEY,
    reference_number INT NOT NULL,
    is_open BOOLEAN NOT NULL,
    status_code VARCHAR(12) NOT NULL,
    title VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    author_email VARCHAR(255),
    deleted_author_id CHAR(36),
    created_at DATETIME NOT NULL,
    published_at DATETIME,
    archived_or_trashed_at DATETIME,
    response_id CHAR(36),
    response_author_id CHAR(36),
    response_body LONGTEXT,
    response_at DATETIME,
    moderation_token CHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE cese_identities (
    id CHAR(36) PRIMARY KEY,
    email VARCHAR(255) UNIQUE,
    display_name VARCHAR(255) NOT NULL,
    is_author BOOLEAN NOT NULL,
    created_at DATETIME NOT NULL,
    unsubscribe_token CHAR(64) NOT NULL,
    date_of_birth DATE,
    postal_address TEXT,
    zip_code VARCHAR(10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE cese_signatures (
    source_id INT PRIMARY KEY,
    proposal_id CHAR(36) NOT NULL,
    voter_email VARCHAR(255),
    participant_id CHAR(36),
    participant_token CHAR(64),
    signed_at DATETIME NOT NULL,
    KEY (proposal_id),
    KEY (voter_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

{{DATA}}
-- A replay uses the same destination. Moving existing proposals and votes is a separate operation.
INSERT INTO cese_import_checks
SELECT 'CESE petitions already exist in another collect step' FROM DUAL
WHERE EXISTS (
    SELECT 1 FROM cese_petitions p JOIN proposal existing ON existing.id = p.id
    WHERE existing.proposal_form_id <> @cese_form_id
);

INSERT INTO cese_import_checks
SELECT 'CESE petitions already exist in another import mode' FROM DUAL
WHERE EXISTS (
    SELECT 1 FROM cese_petitions p JOIN proposal existing ON existing.id = p.id
    WHERE existing.slug <> CONCAT('petition-cese-{{MODE}}-', p.id)
);

INSERT INTO cese_import_checks
SELECT 'A CESE synthetic email or account ID is already in use' FROM DUAL
WHERE {{ANONYMIZED}} AND EXISTS (
    SELECT 1 FROM cese_identities i JOIN fos_user u ON u.email_canonical = i.email OR u.id = i.id
    WHERE u.id <> i.id OR NOT (u.email_canonical <=> i.email)
);

SET @cese_first_date = (SELECT MIN(created_at) FROM cese_petitions);

-- Match accounts by canonical email. Preserve authentication and profile settings.
INSERT INTO user_notifications_configuration (id, unsubscribe_token, on_proposal_comment_mail)
SELECT i.id, i.unsubscribe_token, 0
FROM cese_identities i
LEFT JOIN fos_user by_email ON by_email.email_canonical = i.email
LEFT JOIN fos_user by_id ON by_id.id = i.id
LEFT JOIN user_notifications_configuration n ON n.id = i.id
WHERE by_email.id IS NULL AND by_id.id IS NULL AND n.id IS NULL;

INSERT INTO fos_user (
    id, notifications_configuration_id, enabled, roles, locked, credentials_expired, slug,
    created_at, proposal_votes_count, opinion_version_votes_count, source_votes_count,
    argument_votes_count, remind_account_confirmation, subscribed_to_proposal_news, vip,
    phone_confirmed, consent_external_communication, consent_internal_communication, deleted_account_at,
    username, username_canonical, email, email_canonical, password, date_of_birth, postal_address, zip_code
)
SELECT i.id, i.id, i.email IS NOT NULL, 'a:0:{}', i.email IS NULL, 0,
       CONCAT(IF(i.email IS NULL, 'deleted-', 'cese-'), i.id),
       i.created_at, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
       IF(i.email IS NULL, i.created_at, NULL), i.display_name, LOWER(i.display_name), i.email, i.email, NULL,
       i.date_of_birth, i.postal_address, i.zip_code
FROM cese_identities i
LEFT JOIN fos_user by_email ON by_email.email_canonical = i.email
LEFT JOIN fos_user by_id ON by_id.id = i.id
WHERE by_email.id IS NULL AND by_id.id IS NULL;

-- Only the exported author name takes precedence over an existing display name.
UPDATE fos_user u JOIN cese_identities i ON i.email = u.email_canonical
SET u.username = i.display_name, u.username_canonical = LOWER(i.display_name), u.updated_at = @cese_imported_at
WHERE NOT {{ANONYMIZED}} AND i.is_author = 1 AND u.deleted_account_at IS NULL AND u.anonymized_at IS NULL
  AND NOT (BINARY u.username <=> BINARY i.display_name);

-- Complete the native fields used during participation while preserving existing values.
UPDATE fos_user u JOIN cese_identities i ON i.email = u.email_canonical
SET u.date_of_birth = COALESCE(u.date_of_birth, i.date_of_birth),
    u.postal_address = COALESCE(NULLIF(u.postal_address, ''), i.postal_address, u.postal_address),
    u.zip_code = COALESCE(NULLIF(u.zip_code, ''), i.zip_code, u.zip_code),
    u.updated_at = @cese_imported_at
WHERE u.deleted_account_at IS NULL AND u.anonymized_at IS NULL
  AND ((u.date_of_birth IS NULL AND i.date_of_birth IS NOT NULL)
    OR (NULLIF(u.postal_address, '') IS NULL AND i.postal_address IS NOT NULL)
    OR (NULLIF(u.zip_code, '') IS NULL AND i.zip_code IS NOT NULL));

-- Keep a separate participant for each signature without a usable account, including
-- the extra historical signature that shares a voter's email and petition.
INSERT INTO participant (id, token, phone_confirmed, created_at, last_contributed_at, anonymized_at)
SELECT s.participant_id, s.participant_token, 0,
       s.signed_at, s.signed_at, s.signed_at
FROM cese_signatures s
LEFT JOIN participant existing ON existing.id = s.participant_id
WHERE s.participant_id IS NOT NULL AND existing.id IS NULL;

INSERT INTO cese_import_checks
SELECT 'A CESE author account could not be resolved' FROM DUAL
WHERE EXISTS (
    SELECT 1 FROM cese_petitions p
    LEFT JOIN fos_user by_email ON by_email.email_canonical = p.author_email
    LEFT JOIN fos_user deleted ON deleted.id = p.deleted_author_id
    WHERE COALESCE(by_email.id, deleted.id) IS NULL
);

SET @cese_last_reference = (
    SELECT GREATEST(f.last_proposal_reference, COALESCE(MAX(p.reference), 0))
    FROM proposal_form f LEFT JOIN proposal p ON p.proposal_form_id = f.id
    WHERE f.id = @cese_form_id
    GROUP BY f.last_proposal_reference
);

-- Match the precedence of ProposalPublicationStatusResolver: archive, delete, draft,
-- visible trash, publication. Archived proposals retain their publication date.
INSERT INTO proposal (
    id, author_id, proposal_form_id, status_id, slug, is_archived, is_commentable,
    is_draft, undraft_at, moderation_token, body, published, publishedAt, reference,
    connections_count, title, deleted_at, created_at, trashed_status, trashed_at
)
SELECT p.id, COALESCE(by_email.id, deleted.id), @cese_form_id,
       CASE p.status_code WHEN 'published' THEN @cese_open_status_id WHEN 'archived' THEN @cese_rejected_status_id END,
       CONCAT('petition-cese-{{MODE}}-', p.id),
       p.status_code = 'archived', 0, p.status_code = 'draft', p.published_at,
       p.moderation_token, p.body,
       p.published_at IS NOT NULL, p.published_at,
       @cese_last_reference + ROW_NUMBER() OVER (ORDER BY p.is_open DESC, p.reference_number, p.id),
       0, p.title,
       IF(p.status_code = 'deleted', @cese_imported_at, NULL), p.created_at,
       IF(p.status_code = 'trashed', 'visible', NULL),
       IF(p.status_code = 'trashed', p.archived_or_trashed_at, NULL)
FROM cese_petitions p
LEFT JOIN fos_user by_email ON by_email.email_canonical = p.author_email
LEFT JOIN fos_user deleted ON deleted.id = p.deleted_author_id
LEFT JOIN proposal existing ON existing.id = p.id
WHERE existing.id IS NULL;

SET @cese_inserted_petitions = ROW_COUNT();
UPDATE proposal_form
SET last_proposal_reference = @cese_last_reference + @cese_inserted_petitions
WHERE id = @cese_form_id
  AND last_proposal_reference < @cese_last_reference + @cese_inserted_petitions;

INSERT INTO official_response (id, proposal_id, is_published, published_at, updated_at, body, created_at)
SELECT p.response_id, p.id, 1, p.response_at, p.response_at, p.response_body, p.response_at
FROM cese_petitions p
LEFT JOIN official_response existing ON existing.proposal_id = p.id
WHERE p.response_id IS NOT NULL AND existing.id IS NULL;

INSERT INTO official_response_author (id, user_id, official_response_id)
SELECT p.response_author_id, @cese_response_author_id, r.id
FROM cese_petitions p
JOIN official_response r ON r.id = p.response_id AND r.proposal_id = p.id
LEFT JOIN official_response_author existing ON existing.id = p.response_author_id
WHERE existing.id IS NULL;

CREATE TEMPORARY TABLE cese_signature_votes (
    source_id INT PRIMARY KEY,
    proposal_id CHAR(36) NOT NULL,
    step_id CHAR(36) NOT NULL,
    voter_id CHAR(36),
    participant_id CHAR(36),
    signed_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cese_signature_votes
SELECT s.source_id, s.proposal_id, f.step_id, u.id, s.participant_id, s.signed_at
FROM cese_signatures s
JOIN proposal p ON p.id = s.proposal_id
JOIN proposal_form f ON f.id = p.proposal_form_id
LEFT JOIN fos_user u ON u.email_canonical = s.voter_email;

-- One native collect vote per account or anonymous participant and petition.
-- Existing votes are kept, including votes cast directly on Cap Collectif.
INSERT INTO votes (
    voter_id, participant_id, proposal_id, collect_step_id, voteType, is_accounted,
    is_created_before_workflow, completion_status, published, publishedAt, created_at, private, phone
)
SELECT s.voter_id, s.participant_id, s.proposal_id, s.step_id, 'proposalCollect', 1,
       0, 'COMPLETED', 1, s.signed_at, s.signed_at, 1, ''
FROM cese_signature_votes s
LEFT JOIN votes account_vote ON account_vote.voter_id = s.voter_id
    AND account_vote.proposal_id = s.proposal_id AND account_vote.collect_step_id = s.step_id
LEFT JOIN votes participant_vote ON participant_vote.participant_id = s.participant_id
    AND participant_vote.proposal_id = s.proposal_id AND participant_vote.collect_step_id = s.step_id
WHERE (s.voter_id IS NOT NULL OR s.participant_id IS NOT NULL)
  AND account_vote.id IS NULL AND participant_vote.id IS NULL;

INSERT INTO cese_import_checks
SELECT 'A CESE signature could not be linked to a vote' FROM DUAL
WHERE (SELECT COUNT(*) FROM cese_signature_votes) <> (SELECT COUNT(*) FROM cese_signatures) OR EXISTS (
    SELECT 1 FROM cese_signature_votes s
    LEFT JOIN votes account_vote ON account_vote.voter_id = s.voter_id
        AND account_vote.proposal_id = s.proposal_id AND account_vote.collect_step_id = s.step_id
    LEFT JOIN votes participant_vote ON participant_vote.participant_id = s.participant_id
        AND participant_vote.proposal_id = s.proposal_id AND participant_vote.collect_step_id = s.step_id
    WHERE account_vote.id IS NULL AND participant_vote.id IS NULL
);

COMMIT;
SELECT @cese_project_id AS cese_project_id, @cese_step_id AS cese_collect_step_id;
SELECT COUNT(*) AS cese_petitions FROM cese_petitions;
SELECT COUNT(*) AS cese_signatures FROM cese_signature_votes;
DROP TEMPORARY TABLE cese_import_checks, cese_signature_votes,
    cese_signatures, cese_identities, cese_petitions;
DO RELEASE_LOCK(@cese_lock_name);
SET SESSION sql_mode = @cese_previous_sql_mode;
