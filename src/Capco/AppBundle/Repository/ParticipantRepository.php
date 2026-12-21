<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Service\MailChimpClient;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|Participant find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Participant findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Participant[] findAll()
 *
 * @phpstan-method Participant[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ParticipantRepository extends EntityRepository
{
    public function findConfirmedByPhone(string $phone, ?Participant $excludedParticipant = null): ?Participant
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->where(predicates: 'p.phone = :phone')
            ->andWhere('p.phoneConfirmed = true')
            ->setParameter(key: 'phone', value: $phone)
            ->orderBy(sort: 'p.createdAt', order: 'ASC')
            ->addOrderBy(sort: 'p.id', order: 'ASC')
            ->setMaxResults(maxResults: 1)
        ;

        if ($excludedParticipant instanceof Participant) {
            $qb
                ->andWhere('p != :excludedParticipant')
                ->setParameter(key: 'excludedParticipant', value: $excludedParticipant)
            ;
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findPaginated(
        ?int $limit = null,
        ?int $offset = null,
        ?bool $consentInternalCommunication = null,
        ?bool $emailConfirmed = true,
    ): array {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->setFirstResult(firstResult: $offset ?? 0)
            ->setMaxResults(maxResults: $limit ?? 50)
        ;

        $qb = $this->getParticipantsWithFiltersQueryBuilder(qb: $qb, consentInternalCommunication: $consentInternalCommunication, emailConfirmed: $emailConfirmed);

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    public function countWithFilters(
        ?bool $consentInternalCommunication = null,
        ?bool $emailConfirmed = true,
    ): bool|float|int|string|null {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(p.id)')
        ;

        $qb = $this->getParticipantsWithFiltersQueryBuilder(qb: $qb, consentInternalCommunication: $consentInternalCommunication, emailConfirmed: $emailConfirmed);

        return $qb
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @param null|list<string> $ids
     *
     * @return array<int, array{id: string, email: string, lastContributedAt: \DateTime, anonymizationReminderEmailToken: string, anonymizationReminderMessageId: ?string}>
     */
    public function findInactiveParticipantsEmailAndAnonToken(
        \DatetimeInterface $inactivityLimitDate,
        int $limit,
        ?string $afterId = null,
        ?array $ids = null,
        bool $idsOnly = false
    ): array {
        $qb = $this->inactiveParticipantsReminderQuery(inactivityLimitDate: $inactivityLimitDate)
            ->select(select: $idsOnly ? 'p.id' : 'p.id, p.email, p.lastContributedAt, p.anonymizationReminderEmailToken, p.anonymizationReminderMessageId')
            ->orderBy(sort: 'p.id', order: 'ASC')
            ->setMaxResults(maxResults: $limit)
        ;

        if (null !== $afterId) {
            $qb->andWhere('p.id > :afterId')->setParameter(key: 'afterId', value: $afterId);
        }

        if (null !== $ids) {
            $qb->andWhere('p.id IN (:ids)')->setParameter(key: 'ids', value: $ids);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function countInactiveParticipantsForReminder(\DateTimeInterface $inactivityLimitDate): int
    {
        return (int) $this->inactiveParticipantsReminderQuery(inactivityLimitDate: $inactivityLimitDate)
            ->select(select: 'COUNT(p.id)')->getQuery()->getSingleScalarResult()
        ;
    }

    /** @param \Closure(?string): (null|bool|string) $sendOrCheck */
    public function processAnonymizationReminder(
        string $id,
        string $email,
        \DateTimeInterface $lastContributedAt,
        ?string $messageId,
        int $reminderDays,
        \Closure $sendOrCheck,
    ): bool {
        $connection = $this->getEntityManager()->getConnection();

        return $connection->transactional(func: static function () use ($connection, $id, $email, $lastContributedAt, $messageId, $reminderDays, $sendOrCheck): bool {
            // Keep a concurrent purge or sender from acting on this participant while the send is in flight.
            $eligible = $connection->fetchOne(
                query: <<<'SQL'
                    SELECT id FROM participant
                    WHERE id = :id AND email = :email AND last_contributed_at = :activity
                        AND anonymized_at IS NULL AND anonymization_reminder_email_sent_at IS NULL
                        AND anonymization_reminder_message_id <=> :messageId
                        AND (confirmation_token IS NULL OR anonymization_reminder_message_id IS NOT NULL)
                    FOR UPDATE
                    SQL,
                params: [
                    'id' => $id,
                    'email' => $email,
                    'activity' => $lastContributedAt->format(format: 'Y-m-d H:i:s'),
                    'messageId' => $messageId,
                ]
            );
            if (false === $eligible) {
                return true;
            }

            $result = $sendOrCheck($messageId);
            if (MailChimpClient::REJECTED === $result) {
                // An empty ID is a terminal rejection; a non-empty ID is still pending at Mailchimp.
                $connection->executeStatement(
                    sql: 'UPDATE participant SET anonymization_reminder_message_id = \'\' WHERE id = :id',
                    params: ['id' => $id]
                );

                return true;
            }
            if (null !== $result) {
                $connection->executeStatement(
                    sql: 'UPDATE participant
                    SET anonymization_reminder_email_sent_at = IF(:sent, NOW(), NULL),
                        anonymization_eligibility_at = IF(:sent, DATE_ADD(NOW(), INTERVAL :reminderDays DAY), NULL),
                        anonymization_reminder_message_id = :messageId
                    WHERE id = :id',
                    params: [
                        'id' => $id,
                        'sent' => (int) (true === $result),
                        'reminderDays' => $reminderDays,
                        'messageId' => \is_string(value: $result) ? $result : null,
                    ]
                );
            }

            return false !== $result;
        });
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Participant $entity, bool $flush = true): void
    {
        $this->_em->persist(entity: $entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(Participant $entity, bool $flush = true): void
    {
        $this->_em->remove(entity: $entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findByMediator(Mediator $mediator, ?string $fullname = null, $orderByField = 'createdAt', $orderByDirection = 'DESC')
    {
        $qb = $this->findByMediatorQueryBuilder(mediator: $mediator, fullname: $fullname);

        $qb->orderBy(sort: "p.{$orderByField}", order: $orderByDirection);

        return $qb->getQuery()->getResult();
    }

    public function countByMediator(Mediator $mediator, ?string $fullname = null)
    {
        $qb = $this->findByMediatorQueryBuilder(mediator: $mediator, fullname: $fullname)
            ->select(select: 'COUNT(DISTINCT(p.id))')
        ;

        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException) {
            return 0;
        }
    }

    /**
     * @return array<Participant>
     */
    public function findWithReplies(Project $project, ?QuestionnaireStep $step = null, ?string $term = null): array
    {
        $qb = $this->findWithRepliesQueryBuilder(project: $project, step: $step, term: $term);

        return $qb->getQuery()->getResult();
    }

    public function countWithVotes(Project $project, ?AbstractStep $step = null): int
    {
        $sql = <<<'SQL'
                        SELECT COUNT(p.id)
                        FROM participant p
                        JOIN votes v ON v.participant_id = p.id AND v.voteType IN ('proposalSelection', 'proposalCollect')
                        JOIN step s ON s.id = v.collect_step_id or s.id = v.selection_step_id
                        JOIN project_abstractstep pas ON s.id = pas.step_id
                        WHERE pas.project_id = :project AND v.is_accounted = 1
            SQL;

        if ($step) {
            $sql .= ' AND s.id = :step';
        }

        $em = $this->getEntityManager();
        $stmt = $em->getConnection()->prepare(sql: $sql);

        $params = ['project' => $project->getId()];

        if ($step) {
            $params['step'] = $step->getId();
        }

        $result = $stmt->executeQuery(params: $params);
        $count = $result->fetchOne();

        return $count ?? 0;
    }

    public function countTotalAccountedByMediator(Mediator $mediator): int
    {
        $sql = <<<'SQL'
                        SELECT COUNT(participant.id)
                        FROM (
                                SELECT p.id
                                FROM participant p
                                JOIN votes v ON p.id = v.participant_id
                                WHERE v.mediator_id = :mediator
                                GROUP BY p.id
                                HAVING COUNT(v.id) = SUM(v.is_accounted)
                        ) as participant
            SQL;
        $em = $this->getEntityManager();
        $stmt = $em->getConnection()->prepare(sql: $sql);
        $result = $stmt->executeQuery(params: ['mediator' => $mediator->getId()]);
        $count = $result->fetchOne();

        return $count ?? 0;
    }

    public function countTotalOptInByMediator(Mediator $mediator): int
    {
        $sql = <<<'SQL'
                        SELECT count(participant.id)
                        FROM (
                            SELECT p.id
                            FROM participant p
                            JOIN votes v ON p.id = v.participant_id
                            WHERE v.mediator_id = :mediator
                            AND p.email IS NOT NULL
                            GROUP BY p.email
                        ) as participant
            SQL;
        $em = $this->getEntityManager();
        $stmt = $em->getConnection()->prepare(sql: $sql);
        $result = $stmt->executeQuery(params: ['mediator' => $mediator->getId()]);
        $count = $result->fetchOne();

        return $count ?? 0;
    }

    public function countWithContributionsByProject(Project $project, ?AbstractStep $step = null, ?string $term = null): int
    {
        $em = $this->getEntityManager();

        $participantTermFilter = '';

        if ($term) {
            $participantTermFilter = 'AND (p.firstname LIKE :term OR p.lastname LIKE :term OR p.email LIKE :term)';
        }

        if ($step instanceof ProposalStepInterface) {
            $sql = "
            SELECT COUNT(participants.id)
            FROM (
                SELECT v.participant_id AS id
                FROM votes v
                JOIN participant p ON p.id = v.participant_id
                WHERE v.selection_step_id = :stepId
                  AND v.completion_status = 'COMPLETED'
                  AND v.is_accounted = 1
                  {$participantTermFilter}
                UNION
                SELECT v.participant_id AS id
                FROM votes v
                JOIN participant p ON p.id = v.participant_id
                WHERE v.collect_step_id = :stepId
                  AND v.completion_status = 'COMPLETED'
                  AND v.is_accounted = 1
                  {$participantTermFilter}
                UNION
                SELECT proposal.participant_id AS id
                FROM proposal
                JOIN proposal_form pf ON proposal.proposal_form_id = pf.id AND pf.step_id = :stepId
                JOIN participant p ON p.id = proposal.participant_id
                WHERE proposal.completion_status = 'COMPLETED'
                  AND proposal.published = 1
                  AND proposal.is_draft = 0
                  AND proposal.deleted_at IS NULL
                  {$participantTermFilter}
            ) participants
        ";
        } elseif ($step instanceof QuestionnaireStep) {
            $sql = "
                SELECT COUNT(DISTINCT r.participant_id)
                FROM questionnaire q
                JOIN reply r ON r.questionnaire_id = q.id
                JOIN participant p ON p.id = r.participant_id
                WHERE q.step_id = :stepId
                  AND r.completion_status = 'COMPLETED'
                  {$participantTermFilter}
        ";
        } else {
            $sql = "
                    SELECT COUNT(participants.id)
                    FROM (
                        SELECT v.participant_id AS id
                        FROM project_abstractstep pas
                        JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
                        JOIN votes v ON v.selection_step_id = s.id
                            AND v.completion_status = 'COMPLETED'
                            AND v.is_accounted = 1
                        JOIN participant p ON p.id = v.participant_id
                        WHERE pas.project_id = :projectId
                          {$participantTermFilter}
                        UNION
                        SELECT v.participant_id AS id
                        FROM project_abstractstep pas
                        JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
                        JOIN votes v ON v.collect_step_id = s.id
                            AND v.completion_status = 'COMPLETED'
                            AND v.is_accounted = 1
                        JOIN participant p ON p.id = v.participant_id
                        WHERE pas.project_id = :projectId
                          {$participantTermFilter}
                        UNION
                        SELECT r.participant_id AS id
                        FROM project_abstractstep pas
                        JOIN step s ON pas.step_id = s.id AND s.step_type IN ('questionnaire')
                        JOIN questionnaire q ON s.id = q.step_id
                        JOIN reply r ON r.questionnaire_id = q.id
                            AND r.completion_status = 'COMPLETED'
                        JOIN participant p ON p.id = r.participant_id
                        WHERE pas.project_id = :projectId
                          {$participantTermFilter}
                        UNION
                        SELECT proposal.participant_id AS id
                        FROM project_abstractstep pas
                        JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
                        JOIN proposal_form pf ON pf.step_id = s.id
                        JOIN proposal ON proposal.proposal_form_id = pf.id
                            AND proposal.completion_status = 'COMPLETED'
                            AND proposal.published = 1
                            AND proposal.is_draft = 0
                            AND proposal.deleted_at IS NULL
                        JOIN participant p ON p.id = proposal.participant_id
                        WHERE pas.project_id = :projectId
                          {$participantTermFilter}
                    ) participants
        ";
        }

        $params = [];
        if ($step) {
            $params['stepId'] = $step->getId();
        } else {
            $params = ['projectId' => $project->getId()];
        }

        if ($term) {
            $params['term'] = "%{$term}%";
        }

        $stmt = $em->getConnection()->prepare(sql: $sql);
        $stmt->execute(params: $params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<Participant>
     */
    public function getParticipantsWithContributionsByProject(Project $project, ?AbstractStep $step = null, ?string $term = null): array
    {
        $em = $this->getEntityManager();
        $rsm = new ResultSetMappingBuilder(em: $em);

        $rsm->addRootEntityFromClassMetadata(class: Participant::class, alias: 'p');

        $where = '';
        if ($term) {
            $where .= 'WHERE (p.firstname LIKE :term OR p.lastname LIKE :term OR p.email LIKE :term)';
        }

        if ($step instanceof ProposalStepInterface) {
            $sql = "
            SELECT p.* FROM (
                SELECT distinct p.*
                FROM participant p
                JOIN votes v ON v.participant_id = p.id AND (v.selection_step_id = :stepId OR v.collect_step_id = :stepId) AND v.completion_status = 'COMPLETED' AND v.is_accounted = 1
                UNION
                SELECT distinct p.*
                FROM participant p
                JOIN proposal ON proposal.participant_id = p.id
                    AND proposal.completion_status = 'COMPLETED'
                    AND proposal.published = 1
                    AND proposal.is_draft = 0
                    AND proposal.deleted_at IS NULL
                JOIN proposal_form pf ON proposal.proposal_form_id = pf.id and pf.step_id = :stepId
            ) p ORDER BY p.id, p.firstname
        ";
        } elseif ($step instanceof QuestionnaireStep) {
            $sql = "
                SELECT distinct p.*
                FROM participant p
                JOIN reply r ON r.participant_id = p.id AND r.completion_status = 'COMPLETED'
                JOIN questionnaire q ON r.questionnaire_id = q.id AND q.step_id = :stepId
                ORDER BY p.id, p.firstname
        ";
        } else {
            $sql = "
            SELECT p.* FROM (
                SELECT p.*
                FROM participant p
                JOIN project_abstractstep pas ON pas.project_id = :projectId
                JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
                JOIN votes v ON v.participant_id = p.id AND (v.selection_step_id = s.id OR v.collect_step_id = s.id) AND v.completion_status = 'COMPLETED' AND v.is_accounted = 1
                {$where}
                UNION
                SELECT p.*
                FROM participant p
                JOIN project_abstractstep pas ON pas.project_id = :projectId
                JOIN step s ON pas.step_id = s.id AND s.step_type IN ('questionnaire')
                JOIN reply r ON r.participant_id = p.id AND r.completion_status = 'COMPLETED'
                JOIN questionnaire q ON r.questionnaire_id = q.id AND s.id = q.step_id
                {$where}
                UNION
                SELECT p.*
                FROM participant p
                JOIN project_abstractstep pas ON pas.project_id = :projectId
                JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
                JOIN proposal ON proposal.participant_id = p.id
                    AND proposal.completion_status = 'COMPLETED'
                    AND proposal.published = 1
                    AND proposal.is_draft = 0
                    AND proposal.deleted_at IS NULL
                JOIN proposal_form pf ON proposal.proposal_form_id = pf.id and pf.step_id = s.id
                {$where}
            ) p ORDER BY p.id, p.firstname
        ";
        }

        $query = $em
            ->createNativeQuery(sql: $sql, rsm: $rsm)
            ->setParameter(key: 'projectId', value: $project->getId())
        ;

        if ($step) {
            $query->setParameter(key: 'stepId', value: $step->getId());
        }

        if ($term) {
            $query->setParameter(key: 'term', value: "%{$term}%");
        }

        return $query->getResult();
    }

    /**
     * @return array<Participant>
     */
    public function findWithVotes(Project $project, ?AbstractStep $step = null, ?string $term = null): array
    {
        $em = $this->getEntityManager();
        $rsm = new ResultSetMappingBuilder(em: $em);

        $rsm->addRootEntityFromClassMetadata(class: Participant::class, alias: 'p');

        $sql = <<<'SQL'
                        SELECT p.*
                        FROM participant p
                        JOIN votes v ON v.participant_id = p.id AND v.voteType IN ('proposalSelection', 'proposalCollect')
                        JOIN step s ON s.id = v.collect_step_id or s.id = v.selection_step_id
                        JOIN project_abstractstep pas ON s.id = pas.step_id
                        WHERE pas.project_id = :project AND v.is_accounted = 1
            SQL;

        if ($term) {
            $sql .= ' AND (p.firstname LIKE :term OR p.lastname LIKE :term OR p.email LIKE :term)';
        }

        if ($step) {
            $sql .= ' AND s.id = :step';
        }

        $sql .= ' ORDER BY p.id, p.firstname ASC';

        $query = $em
            ->createNativeQuery(sql: $sql, rsm: $rsm)
            ->setParameter(key: 'project', value: $project->getId())
        ;

        if ($step) {
            $query->setParameter(key: 'step', value: $step->getId());
        }

        if ($term) {
            $query->setParameter(key: 'term', value: "%{$term}%");
        }

        return $query->getResult();
    }

    public function findByTokens(string $token, string $base64Token): ?Participant
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->where(predicates: 'p.token = :token')
            ->orWhere('p.token = :base64Token')
            ->setParameter(key: 'token', value: $token)
            ->setParameter(key: 'base64Token', value: $base64Token)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * @return array<Participant>
     */
    public function getQuestionnaireParticipants(Questionnaire $questionnaire, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'p')
            ->innerJoin(join: 'p.replies', alias: 'r')
            ->innerJoin(join: 'r.questionnaire', alias: 'q')
            ->where(predicates: 'q.id = :questionnaireId')
            ->andWhere('r.draft = :draft')
            ->groupBy(groupBy: 'p.id')
            ->orderBy(sort: 'p.id', order: 'ASC')
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
            ->setParameter(key: 'draft', value: false)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @param array<int, string> $ids
     *
     * @return array<Participant>
     */
    public function hydrateFromIdsOrdered(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $qb = $this->createQueryBuilder(alias: 'participant');
        $qb->where(predicates: 'participant.id IN (:ids)')
            ->addOrderBy(sort: 'FIELD(participant.id, :ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function hasNewParticipantsForAQuestionnaire(Questionnaire $questionnaire, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'count(p.id)')
            ->innerJoin(join: 'p.replies', alias: 'r')
            ->innerJoin(join: 'r.questionnaire', alias: 'q')
            ->where(predicates: 'q.id = :questionnaireId')
            ->andWhere('p.updatedAt > :userLastUpdateDate')
            ->orWhere('r.updatedAt > :replyLastUpdateDate')
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
            ->setParameter(key: 'userLastUpdateDate', value: $mostRecentFileModificationDate)
            ->setParameter(key: 'replyLastUpdateDate', value: $mostRecentFileModificationDate)
        ;

        return $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function getParticipantsWithFiltersQueryBuilder(QueryBuilder $qb, ?bool $consentInternalCommunication = null, ?bool $emailConfirmed = null): QueryBuilder
    {
        if (null !== $consentInternalCommunication) {
            $qb->andWhere('p.consentInternalCommunication = :consentInternalCommunication');
            $qb->andWhere('p.confirmationToken IS NULL');
            $qb->andWhere('p.email IS NOT NULL');
            $qb->setParameter(key: 'consentInternalCommunication', value: $consentInternalCommunication);
        }

        if (null !== $emailConfirmed) {
            $qb->andWhere('p.email IS NOT NULL');

            $confirmationTokenCondition = $emailConfirmed ? 'IS NULL' : 'IS NOT NULL';
            $qb->andWhere("p.confirmationToken {$confirmationTokenCondition}");
        }

        return $qb;
    }

    /**
     * @return array<Participant>
     */
    public function findWithProposals(Project $project, ?CollectStep $step = null, ?string $term = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->join(join: 'pr.proposals', alias: 'p')
            ->join(join: 'p.proposalForm', alias: 'pf')
            ->join(join: 'pf.step', alias: 's')
            ->join(join: 's.projectAbstractStep', alias: 'pas')
            ->where(predicates: 'pas.project = :project')
            ->addOrderBy(sort: 'pr.id')
            ->addOrderBy(sort: 'pr.firstname', order: 'ASC')
            ->setParameter(key: 'project', value: $project->getId())
        ;

        if ($term) {
            $qb->andWhere('pr.firstname LIKE :term OR pr.lastname LIKE :term OR pr.email LIKE :term')
                ->setParameter(key: 'term', value: '%' . $term . '%')
            ;
        }

        if ($step) {
            $qb->andWhere('pas.step = :step')
                ->setParameter(key: 'step', value: $step->getId())
            ;
        }

        return $qb->getQuery()->getResult();
    }

    public function findWithContributionsByProjectAndParticipant(Project $project, Participant $participant): bool
    {
        $em = $this->getEntityManager();
        $sql = "
            SELECT p.id
            FROM participant p
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
            JOIN votes v ON v.participant_id = p.id AND (v.selection_step_id = s.id OR v.collect_step_id = s.id) AND v.is_accounted = 1
            WHERE p.id = :participantId
            UNION
            SELECT p.id
            FROM participant p
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('questionnaire')
            JOIN reply r ON r.participant_id = p.id AND r.completion_status = 'COMPLETED'
            JOIN questionnaire q ON r.questionnaire_id = q.id AND s.id = q.step_id
            WHERE p.id = :participantId
            UNION
            SELECT p.id
            FROM participant p
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
            JOIN proposal ON proposal.participant_id = p.id
                AND proposal.completion_status = 'COMPLETED'
                AND proposal.published = 1
                AND proposal.is_draft = 0
                AND proposal.deleted_at IS NULL
            JOIN proposal_form pf ON proposal.proposal_form_id = pf.id AND pf.step_id = s.id
            WHERE p.id = :participantId
";

        $params = ['projectId' => $project->getId(), 'participantId' => $participant->getId()];

        return $em->getConnection()->executeStatement(sql: $sql, params: $params) > 0;
    }

    /**
     * @return array<Participant>
     */
    public function getParticipantsInMailingList(
        MailingList $mailingList,
        bool $validEmailOnly = true,
        bool $consentInternalOnly = true,
        ?int $offset = null,
        ?int $limit = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->innerJoin(
                join: 'CapcoAppBundle:MailingListUser',
                alias: 'mlu',
                conditionType: 'WITH',
                condition: 'mlu.participant = p'
            )
            ->where(predicates: 'mlu.mailingList = :mailingList')
            ->orderBy(sort: 'p.createdAt')
            ->setParameter(key: 'mailingList', value: $mailingList)
        ;
        if ($validEmailOnly) {
            $qb->andWhere('p.email IS NOT NULL');
        }
        if ($consentInternalOnly) {
            $qb->andWhere('p.consentInternalCommunication = 1');
        }
        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }
        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countParticipantsInMailingList(
        MailingList $mailingList,
        bool $validEmailOnly = true,
        bool $consentInternalOnly = true
    ): int {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'count(p.id)')
            ->innerJoin(
                join: 'CapcoAppBundle:MailingListUser',
                alias: 'mlu',
                conditionType: 'WITH',
                condition: 'mlu.participant = p'
            )
            ->where(predicates: 'mlu.mailingList = :mailingList')
            ->setParameter(key: 'mailingList', value: $mailingList)
        ;
        if ($validEmailOnly) {
            $qb->andWhere('p.email IS NOT NULL');
        }
        if ($consentInternalOnly) {
            $qb->andWhere('p.consentInternalCommunication = 1');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<Participant>
     */
    public function findVotersForSelection(SelectionStep $selectionStep, int $offset, int $limit): array
    {
        $subQueryBuilder = $this->createQueryBuilder(alias: 'pv');
        $subQuery = $subQueryBuilder->select(select: 'IDENTITY(participantVote.participant)')
            ->from(from: 'CapcoAppBundle:ProposalSelectionVote', alias: 'participantVote')
            ->where(predicates: 'participantVote.selectionStep = :selectionStep')
            ->andWhere('participantVote.isAccounted = 1')
            ->getDQL()
        ;

        $queryBuilder = $this->createQueryBuilder(alias: 'participant');
        $query = $queryBuilder->select(select: 'participant')
            ->where(
                predicates: $queryBuilder->expr()->in(x: 'participant.id', y: $subQuery)
            )
            ->setParameter(key: 'selectionStep', value: $selectionStep)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
            ->getQuery()
        ;

        return $query->getResult();
    }

    /**
     * @return array<Participant>
     */
    public function findVotersAndProposalForCollect(CollectStep $collectStep, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'participant');

        $qb
            ->distinct()
            ->leftJoin(
                join: 'CapcoAppBundle:ProposalCollectVote',
                alias: 'vote',
                conditionType: 'WITH',
                condition: 'vote.participant = participant AND vote.collectStep = :collectStep AND vote.isAccounted = 1'
            )
            ->leftJoin(
                join: 'CapcoAppBundle:Proposal',
                alias: 'proposal',
                conditionType: 'WITH',
                condition: 'proposal.participant = participant'
            )
            ->leftJoin(
                join: 'proposal.proposalForm',
                alias: 'proposalForm'
            )
            ->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->isNotNull(x: 'vote.id'),
                    $qb->expr()->andX(
                        'proposalForm.step = :collectStep',
                        $qb->expr()->isNotNull(x: 'proposal.id')
                    )
                )
            )
            ->setParameter(key: 'collectStep', value: $collectStep)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
        ;

        return $qb->getQuery()->getResult();
    }

    public function hasNewParticipantsForASelectionStep(SelectionStep $selectionStep, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(DISTINCT p.id)')
            ->join(join: 'CapcoAppBundle:ProposalSelectionVote', alias: 'pv', conditionType: 'WITH', condition: 'pv.participant = p.id')
            ->where(predicates: 'pv.createdAt > :date OR p.updatedAt > :date')
            ->andWhere('pv.selectionStep = :selectionStep')
        ;

        $qb->setParameters(parameters: [
            'selectionStep' => $selectionStep->getId(),
            'date' => $mostRecentFileModificationDate->format(format: 'Y-m-d H:i:s'),
        ]);

        return ($qb->getQuery()->getSingleScalarResult() ?? 0) > 0;
    }

    public function hasNewParticipantsForACollectStep(CollectStep $collectStep, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(DISTINCT p.id)')
            ->join(join: 'CapcoAppBundle:ProposalCollectVote', alias: 'pv', conditionType: 'WITH', condition: 'pv.participant = p.id')
            ->where(predicates: 'pv.createdAt > :date OR p.updatedAt > :date')
            ->andWhere('pv.collectStep = :collectStep')
        ;

        $qb->setParameters(parameters: [
            'collectStep' => $collectStep->getId(),
            'date' => $mostRecentFileModificationDate->format(format: 'Y-m-d H:i:s'),
        ]);

        return ($qb->getQuery()->getSingleScalarResult() ?? 0) > 0;
    }

    /**
     * @param array<string> $ids
     *
     * @return array<Participant>
     */
    public function hydrateFromIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $qb = $this->createQueryBuilder(alias: 'p');
        $qb->where(predicates: 'p.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    private function inactiveParticipantsReminderQuery(\DateTimeInterface $inactivityLimitDate): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'p')
            ->andWhere('p.anonymizedAt IS NULL')
            ->andWhere('p.lastContributedAt IS NOT NULL')
            ->andWhere('p.lastContributedAt < :inactivityLimitDate')
            ->andWhere("p.email <> ''")
            ->andWhere('p.anonymizationReminderEmailToken IS NOT NULL')
            ->andWhere('p.anonymizationReminderEmailSentAt IS NULL')
            ->andWhere("p.anonymizationReminderMessageId IS NULL OR p.anonymizationReminderMessageId <> ''")
            ->andWhere('p.confirmationToken IS NULL OR p.anonymizationReminderMessageId IS NOT NULL')
            ->setParameter(key: 'inactivityLimitDate', value: $inactivityLimitDate->format(format: 'Y-m-d H:i:s'))
        ;
    }

    private function findWithRepliesQueryBuilder(Project $project, ?QuestionnaireStep $step = null, ?string $term = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->join(join: 'p.replies', alias: 'r')
            ->join(join: 'r.questionnaire', alias: 'q')
            ->join(join: 'q.step', alias: 's')
            ->join(join: 's.projectAbstractStep', alias: 'pas')
            ->where(predicates: 'pas.project = :project')
            ->andWhere('r.participant IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
        ;

        if ($term) {
            $qb->andWhere('p.firstname LIKE :term OR p.lastname LIKE :term OR p.email LIKE :term')
                ->setParameter(key: 'term', value: '%' . $term . '%')
            ;
        }

        if ($step) {
            $qb->andWhere('s.step = :step');
            $qb->setParameter(key: 'step', value: $step);
        }

        return $qb;
    }

    private function findByMediatorQueryBuilder(Mediator $mediator, ?string $fullname = null): QueryBuilder
    {
        $step = $mediator->getStep();

        $qb = $this->createQueryBuilder(alias: 'p')
            ->join(join: 'p.mediatorParticipantSteps', alias: 'mps')
            ->where(predicates: 'mps.step = :step')
            ->andWhere('mps.mediator = :mediator')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'mediator', value: $mediator)
        ;

        if ($fullname) {
            $qb->andWhere("CONCAT(p.firstname, ' ', p.lastname) LIKE :fullname")
                ->setParameter(key: 'fullname', value: "%{$fullname}%")
            ;
        } else {
            $qb->orderBy(sort: 'p.createdAt');
        }

        return $qb;
    }
}
