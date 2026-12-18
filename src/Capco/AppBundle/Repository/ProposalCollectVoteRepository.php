<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\AppBundle\Traits\ProposalCollectVoteRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ProposalCollectVoteRepository extends EntityRepository
{
    use ContributionRepositoryTrait;
    use ProposalCollectVoteRepositoryTrait;

    public function getAnonymousVotesCountByStep(CollectStep $step): int
    {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->andWhere('pv.private = true')
            ->andWhere('pv.collectStep = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getByProposalIdsAndStepAndUser(
        array $ids,
        CollectStep $step,
        User $author
    ): array {
        return $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.user = :author')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.proposal IN (:ids)')
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'ids', value: $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function countByConfirmedParticipantEmail(string $email, CollectStep $step): int
    {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->join(join: 'pv.participant', alias: 'p')
            ->where(predicates: 'p.email = :email')
            ->andWhere('p.confirmationToken IS NULL')
            ->andWhere('pv.collectStep = :step')
            ->setParameter(key: 'email', value: $email)
            ->setParameter(key: 'step', value: $step)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<ProposalCollectVote>
     */
    public function findExistingContributorByStepAndPhoneNumber(CollectStep $step, string $phone, ContributorInterface $contributor): array
    {
        $participantFilter = '';
        $userFilter = '';

        if ($contributor instanceof Participant) {
            $participantFilter = ' AND participant <> :contributor';
        }

        if ($contributor instanceof User) {
            $userFilter = ' AND author <> :contributor';
        }

        $qb = $this->createQueryBuilder(alias: 'v')
            ->leftJoin(join: 'v.participant', alias: 'participant')
            ->leftJoin(join: 'v.user', alias: 'author')
            ->where(predicates: 'participant.phone = :phone AND participant.phoneConfirmed = 1' . $participantFilter)
            ->orWhere('author.phone = :phone AND author.phoneConfirmed = 1' . $userFilter)
            ->andWhere('v.collectStep = :step')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'phone', value: $phone)
            ->setParameter(key: 'contributor', value: $contributor)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getByProposalAndStepAndUser(
        Proposal $proposal,
        CollectStep $step,
        User $author
    ): ?ProposalCollectVote {
        return $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.user = :author')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.proposal = :proposal')
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'proposal', value: $proposal)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getByProposalAndStep(
        Proposal $proposal,
        CollectStep $step,
        int $limit,
        int $offset,
        string $field,
        string $direction,
        bool $includeUnpublished
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.proposal = :proposal')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        if (!$includeUnpublished) {
            $qb->andWhere('pv.published = true');
        }

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'pv.publishedAt', order: $direction);
        }

        if ($limit > 0) {
            $qb->setMaxResults(maxResults: $limit);
        }
        $qb->setFirstResult(firstResult: $offset);

        return new Paginator(query: $qb);
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        return $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(DISTINCT pv.id)')
            ->andWhere('pv.user = :author')
            ->andWhere('pv.published = true')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('pv.collectStep IN (:steps)')
            ->setParameter(
                key: 'steps',
                value: array_filter(array: $project->getRealSteps(), callback: fn ($step) => $step->isCollectStep() || $step->isSelectionStep())
            )
            ->setParameter(key: 'author', value: $author)
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $author, CollectStep $step): int
    {
        return $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(DISTINCT pv.id)')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.user = :author')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'step', value: $step)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByAuthorAndStep(
        User $author,
        CollectStep $step,
        int $limit = 0,
        int $offset = 0,
        ?string $field = null,
        ?string $direction = null
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.user = :author')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.id IS NOT NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'author', value: $author)
        ;

        if ($field && $direction) {
            if ('PUBLISHED_AT' === $field) {
                $qb->addOrderBy(sort: 'pv.publishedAt', order: $direction);
            }
            if ('POSITION' === $field) {
                $qb->addOrderBy(sort: 'pv.position', order: $direction);
            }
        }

        if ($limit > 0) {
            $qb->setMaxResults(maxResults: $limit);
        }
        $qb->setFirstResult(firstResult: $offset);

        return new Paginator(query: $qb);
    }

    // TODO remove this duplicate

    /**
     * @return list<ProposalCollectVote>
     */
    public function getVotesByStepAndContributor(
        CollectStep $step,
        ContributorInterface $contributor,
        bool $published = true,
        ?string $completionStatus = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select('pv', 'proposal')
            ->andWhere('pv.collectStep = :step')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.id IS NOT NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($contributor instanceof User) {
            $qb->andWhere('pv.user = :user');
            $qb->setParameter(key: 'user', value: $contributor);
        } elseif ($contributor instanceof Participant) {
            $qb->andWhere('pv.participant = :participant');
            $qb->setParameter(key: 'participant', value: $contributor);
        }

        if ($published) {
            $qb->andWhere('pv.published = true');
        }

        if (null !== $completionStatus) {
            $qb->andWhere('pv.completionStatus = :completionStatus')->setParameter(key: 'completionStatus', value: $completionStatus);
        }

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    public function getUserVotesGroupedByStepIds(array $collectStepsIds, ?User $user = null): array
    {
        $userVotes = [];
        if ($user) {
            foreach ($collectStepsIds as $id) {
                $qb = $this->createQueryBuilder(alias: 'pv')
                    ->select(select: 'proposal.id')
                    ->andWhere('pv.collectStep = :id')
                    ->andWhere('pv.user = :user')
                    ->leftJoin(join: 'pv.proposal', alias: 'proposal')
                    ->andWhere('proposal.deletedAt IS NULL')
                    ->setParameter(key: 'user', value: $user)
                    ->setParameter(key: 'id', value: $id)
                ;
                $results = $qb->getQuery()->getScalarResult();
                $mappedValues = [];

                foreach (array_column(array: $results, column_key: 'id') as $key => $id2) {
                    $mappedValues[$key] = $id2;
                }

                $userVotes[$id] = $mappedValues;
            }
        }

        foreach ($collectStepsIds as $id) {
            if (!isset($userVotes[$id])) {
                $userVotes[$id] = [];
            }
        }

        return $userVotes;
    }

    public function countVotesByStepAndUser(CollectStep $step, User $user): int
    {
        return (int) $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.id IS NOT NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('pv.collectStep = :collectStep')
            ->andWhere('pv.user = :user')
            ->setParameter(key: 'collectStep', value: $step)
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countVotesByProposalIdsAndStep(
        array $ids,
        CollectStep $step,
        bool $includeUnpublished
    ): array {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'id', alias: 'id');
        $rsm->addScalarResult(columnName: 'total', alias: 'total');
        // TODO includeUnpublished
        $query = $this->_em
            ->createNativeQuery(
                sql: "SELECT v.proposal_id as id, COUNT(v.id) as total
              FROM votes v
              WHERE v.collect_step_id = :collect_step_id
                AND v.proposal_id IN (:ids)
                AND v.published = 1
                AND v.voteType IN ('proposalCollect')
              GROUP BY v.proposal_id
          ",
                rsm: $rsm
            )
            ->setParameter(key: 'collect_step_id', value: $step->getId())
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $query->getResult();
    }

    public function countVotesByProposalAndStep(
        Proposal $proposal,
        CollectStep $step,
        bool $includeUnpublished
    ): int {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('pv.proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->setParameter(key: 'step', value: $step)
        ;

        if (!$includeUnpublished) {
            $qb->andWhere('pv.published = true');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countVotesByProposal($proposalId, bool $includeUnpublished): int
    {
        if (!\is_string(value: $proposalId) && $proposalId instanceof Proposal) {
            $proposalId = $proposalId->getId();
        }

        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->leftJoin(join: 'pv.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposalId)
        ;

        if (!$includeUnpublished) {
            $qb->andWhere('pv.published = true');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getCountsByProposalGroupedByStepsId(Proposal $proposal): array
    {
        return $this->getCountsByProposalGroupedBySteps(proposal: $proposal);
    }

    public function getCountsByProposalGroupedByStepsTitle(Proposal $proposal): array
    {
        return $this->getCountsByProposalGroupedBySteps(proposal: $proposal, asTitle: true);
    }

    public function getVotesForProposalByStepId(
        Proposal $proposal,
        string $stepId,
        $limit = null,
        $offset = 0
    ): array {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->leftJoin(join: 'pv.collectStep', alias: 'cs')
            ->where(predicates: 'pv.proposal = :proposal')
            ->andWhere('pv.published = true')
            ->setParameter(key: 'proposal', value: $proposal)
            ->andWhere('cs.id = :stepId')
            ->setParameter(key: 'stepId', value: $stepId)
            ->addOrderBy(sort: 'pv.createdAt', order: 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
            $qb->setFirstResult(firstResult: $offset);
        }

        return $qb->getQuery()->getResult();
    }

    public function getVotesCountForCollectStep(
        CollectStep $step,
        $themeId = null,
        $districtId = null
    ): int {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->leftJoin(join: 'pv.proposal', alias: 'p')
            ->andWhere('pv.collectStep = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($themeId) {
            $qb->leftJoin(join: 'p.theme', alias: 't')
                ->andWhere('t.id = :themeId')
                ->setParameter(key: 'themeId', value: $themeId)
            ;
        }

        if ($districtId) {
            $qb->leftJoin(join: 'p.district', alias: 'd')
                ->andWhere('d.id = :districtId')
                ->setParameter(key: 'districtId', value: $districtId)
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<AbstractVote>
     */
    public function getVotesForProposal(
        Proposal $proposal,
        ?int $limit = null,
        ?int $offset = null,
        ?string $field = null,
        ?string $direction = 'ASC'
    ): array {
        $query = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        if ('PUBLISHED_AT' === $field) {
            $query->addOrderBy(sort: 'pv.publishedAt', order: $direction);
        }

        if ($limit) {
            $query->setMaxResults(maxResults: $limit);
            $query->setFirstResult(firstResult: $offset);
        }

        return $query->getQuery()->getResult();
    }

    public function countPointsOnPublishedCollectVoteByStep(
        CollectStep $step,
        bool $onlyAccounted = true
    ): int {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select('pv.position as position', 'cs.votesLimit as max', 'cs.votesMin as min')
            ->andWhere('pv.collectStep = :step')
            ->innerJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('pv.position IS NOT NULL')
            ->andWhere('pv.published = 1')
        ;
        if ($onlyAccounted) {
            $qb->andWhere('pv.isAccounted = 1');
        }

        $results = $qb
            ->andWhere('proposal.draft = 0')
            ->andWhere('proposal.trashedAt IS NULL')
            ->andWhere('proposal.published = 1')
            ->setParameter(key: 'step', value: $step)
            ->getQuery()
            ->getResult()
        ;

        $pointsOnStep = 0;

        /** @var ProposalCollectVote $result */
        foreach ($results as $result) {
            $pointsAvailable = [];
            for ($i = $result['max']; $i > 0; --$i) {
                $pointsAvailable[] = $i;
            }

            $pointsOnStep += $pointsAvailable[$result['position']];
        }

        return $pointsOnStep;
    }

    /**
     * @return Paginator<QueryBuilder>
     */
    public function getByTokenAndStep(
        CollectStep $step,
        string $token,
        int $limit = 0,
        int $offset = 0,
        ?string $field = null,
        ?string $direction = null
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.collectStep = :step')
            ->join(join: 'pv.participant', alias: 'participant', conditionType: Join::WITH, condition: 'participant.token = :token')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.id IS NOT NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'token', value: $token)
        ;

        if ($field && $direction) {
            if ('PUBLISHED_AT' === $field) {
                $qb->addOrderBy(sort: 'pv.publishedAt', order: $direction);
            }
            if ('POSITION' === $field) {
                $qb->addOrderBy(sort: 'pv.position', order: $direction);
            }
        }

        if ($limit > 0) {
            $qb->setMaxResults(maxResults: $limit);
        }
        $qb->setFirstResult(firstResult: $offset);

        return new Paginator(query: $qb);
    }

    public function countByTokenAndStep(CollectStep $step, string $token): ?int
    {
        return (int) $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(DISTINCT pv.id)')
            ->andWhere('pv.collectStep = :step')
            ->join(join: 'pv.participant', alias: 'participant', conditionType: Join::WITH, condition: 'participant.token = :token')
            ->leftJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->setParameter(key: 'token', value: $token)
            ->setParameter(key: 'step', value: $step)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 'pv')
            ->select(select: 'COUNT(pv.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return array<ProposalCollectVote>
     */
    public function findByParticipantAndStep(Participant $participant, CollectStep $step, bool $published = true): array
    {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->where(predicates: 'v.participant = :participant')
            ->andwhere('v.collectStep = :step')
            ->setParameter(key: 'participant', value: $participant)
            ->setParameter(key: 'step', value: $step)
        ;

        if ($published) {
            $qb->andWhere('v.published = 1');
        }

        return $qb->getQuery()->getResult();
    }

    public function findOneByProposalTokenAndStep(Proposal $proposal, string $token, CollectStep $step): ?ProposalCollectVote
    {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->join(join: 'pv.participant', alias: 'participant')
            ->andWhere('pv.proposal = :proposal')
            ->andWhere('pv.collectStep = :step')
            ->andWhere('participant.token = :token')
            ->setParameter(key: 'proposal', value: $proposal)
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'token', value: $token)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function countDistinctParticipantPublishedCollectVoteByStep(
        CollectStep $step,
        bool $onlyAccounted
    ): int {
        return (int) ($this->countDistinctParticipantPublishedVotesBySteps(stepIds: [$step->getId()], onlyAccounted: $onlyAccounted)[$step->getId()] ?? 0);
    }

    /**
     * @param list<string> $stepIds
     *
     * @return array<array-key, int>
     */
    public function countDistinctParticipantPublishedVotesBySteps(array $stepIds, bool $onlyAccounted): array
    {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->select('IDENTITY(pv.collectStep) AS stepId', 'COUNT(DISTINCT pv.participant) AS voteCount')
            ->andWhere('pv.collectStep IN (:stepIds)')
            ->innerJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('proposal.draft = 0')
            ->andWhere('proposal.trashedAt IS NULL')
            ->setParameter(key: 'stepIds', value: $stepIds)
            ->groupBy(groupBy: 'pv.collectStep')
        ;

        if ($onlyAccounted) {
            $qb->andWhere('pv.isAccounted = 1');
        }

        $counts = [];
        foreach ($qb->getQuery()->getScalarResult() as $row) {
            $counts[(string) $row['stepId']] = (int) $row['voteCount'];
        }

        return $counts;
    }

    /**
     * @return array<ProposalCollectVote>
     */
    public function findByParticipantEmail(string $participantEmail, CollectStep $step): array
    {
        return $this->createQueryBuilder(alias: 'v')
            ->join(join: 'v.participant', alias: 'participant')
            ->where(predicates: 'participant.email = :participantEmail')
            ->andWhere('participant.confirmationToken IS NULL')
            ->andWhere('v.collectStep = :step')
            ->setParameters(parameters: [
                'participantEmail' => $participantEmail,
                'step' => $step,
            ])
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return iterable<ProposalCollectVote>
     */
    public function findForVotesExport(CollectStep $step): iterable
    {
        $qb = $this->votesExportQueryBuilder(step: $step);

        return $qb->getQuery()->toIterable();
    }

    public function countForVotesExport(CollectStep $step): int
    {
        $qb = $this->votesExportQueryBuilder(step: $step)
            ->select(select: 'COUNT(v)')
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    public function exportVotesByProposalAndStep(CollectStep $step, Proposal $proposal): iterable
    {
        $sql = <<<'SQL'
                        select v.created_at, v.publishedAt, v.published, v.is_accounted, v.private, v.id vote_id, v.position
                           ,(IFNULL(u.id, participant.id)) author_id,
                            (IFNULL(u.username, participant.username)) author_username,
                            IF(u.id IS NULL, participant.anonymized_at IS NOT NULL, u.anonymized_at IS NOT NULL OR u.deleted_account_at IS NOT NULL) author_is_anonymized,
                            (IFNULL(u.email, participant.email)) author_email,
                            (IFNULL(u.confirmation_token, participant.confirmation_token)) author_email_confirmed,
                            (IFNULL(u.consent_internal_communication, participant.consent_internal_communication)) author_consent_internal_communication,
                            (IFNULL(u.phone, participant.phone)) author_phone,
                            (IFNULL(u.phone_confirmed, participant.phone_confirmed)) author_phone_confirmed,
                            (IFNULL(u.firstname, participant.firstname)) author_firstname,
                            (IFNULL(u.lastname, participant.lastname)) author_lastname,
                            (IFNULL(u.usage_firstname, participant.usage_firstname)) author_usage_firstname,
                            (IFNULL(u.usage_lastname, participant.usage_lastname)) author_usage_lastname,
                            (IFNULL(u.date_of_birth, participant.date_of_birth)) author_date_of_birth,
                            (IFNULL(u.slug, '')) author_slug,
                            (IFNULL(u.zip_code, participant.zip_code)) author_zip_code,
                            (IFNULL(JSON_EXTRACT(u.postal_address, '$[0].formatted_address'), JSON_EXTRACT(participant.postal_address, '$[0].formatted_address'))) author_postal_address,
                            (IFNULL(u.city, '')) author_city,
                            (IFNULL(u.user_identification_code, '')) author_identification_code,
                            u.user_type_id,
                           user_type_translation.name user_type_name
                            from votes v
                            join proposal p on v.proposal_id = p.id
                            left join fos_user u on v.voter_id = u.id
                            left join user_type_translation on user_type_translation.translatable_id = u.user_type_id and user_type_translation.locale = u.locale
                            left join participant on v.participant_id = participant.id
                            where v.is_accounted = 1 and v.published = 1 and p.id = :proposal and v.collect_step_id = :stepId
            SQL;

        $connection = $this->_em->getConnection();

        $stmt = $connection->executeQuery(sql: $sql, params: [
            'proposal' => $proposal->getId(),
            'stepId' => $step->getId(),
        ]);

        $rows = $stmt->fetchAllAssociative();

        foreach ($rows as $row) {
            yield $row;
        }
    }

    /**
     * Get aggregated statistics (vote counts and proposal counts) per user for a CollectStep.
     *
     * @return array{votes: array<string, int>, proposals: array<string, int>, votedProposalReferences: array<string, string>}
     */
    public function getUserStatsForStep(CollectStep $step): array
    {
        $connection = $this->_em->getConnection();

        $votesMap = [];
        $votedProposalReferencesMap = [];
        if ($step->isVotable()) {
            $votesOrderBy = $step->isVotesRanking()
                ? "COALESCE(v.position, 999999) ASC, v.created_at ASC, CONCAT(pf.reference, '-', p.reference) ASC"
                : "v.created_at ASC, CONCAT(pf.reference, '-', p.reference) ASC";

            $votesSql = <<<'SQL'
                    SELECT
                        IFNULL(v.voter_id, v.participant_id) as user_id,
                        COUNT(*) as total_votes,
                        GROUP_CONCAT(
                            CONCAT(pf.reference, '-', p.reference)
                            ORDER BY %s
                            SEPARATOR ','
                        ) as voted_proposal_references
                    FROM votes v
                    INNER JOIN proposal p ON v.proposal_id = p.id
                    INNER JOIN fos_user proposal_author ON p.author_id = proposal_author.id
                    INNER JOIN proposal_form pf ON p.proposal_form_id = pf.id
                    WHERE v.collect_step_id = :step_id
                      AND v.is_accounted = 1
                      AND v.published = 1
                      AND proposal_author.confirmation_token IS NULL
                      AND p.deleted_at IS NULL
                      AND p.is_draft = 0
                      AND p.trashed_at IS NULL
                      AND p.published = 1
                    GROUP BY IFNULL(v.voter_id, v.participant_id)
                SQL;

            $votesSql = sprintf($votesSql, $votesOrderBy);
            $votesResult = $connection->executeQuery(sql: $votesSql, params: ['step_id' => $step->getId()])->fetchAllAssociative();
            foreach ($votesResult as $row) {
                $votesMap[(string) $row['user_id']] = (int) $row['total_votes'];
                $votedProposalReferencesMap[(string) $row['user_id']] = (string) ($row['voted_proposal_references'] ?? '');
            }
        }

        $proposalsSql = <<<'SQL'
                SELECT
                    p.author_id as user_id,
                    COUNT(*) as total_proposals
                FROM proposal p
                INNER JOIN fos_user proposal_author ON p.author_id = proposal_author.id
                INNER JOIN proposal_form pf ON p.proposal_form_id = pf.id
                WHERE pf.step_id = :step_id
                  AND proposal_author.confirmation_token IS NULL
                  AND p.deleted_at IS NULL
                  AND p.is_draft = 0
                  AND p.trashed_at IS NULL
                  AND p.published = 1
                GROUP BY p.author_id
            SQL;

        $proposalsResult = $connection->executeQuery(sql: $proposalsSql, params: ['step_id' => $step->getId()])->fetchAllAssociative();
        $proposalsMap = [];
        foreach ($proposalsResult as $row) {
            $proposalsMap[(string) $row['user_id']] = (int) $row['total_proposals'];
        }

        return [
            'votes' => $votesMap,
            'proposals' => $proposalsMap,
            'votedProposalReferences' => $votedProposalReferencesMap,
        ];
    }

    private function getCountsByProposalGroupedBySteps(
        Proposal $proposal,
        bool $asTitle = false
    ): array {
        if (!$proposal->getProposalForm()->getStep()) {
            return [];
        }

        $qb = $this->createQueryBuilder(alias: 'pv');

        if ($asTitle) {
            $qb->select(
                'cs.title as stepId',
                'pv.position as position',
                'cs.votesLimit as max',
                'cs.votesRanking as votesRanking'
            );
            $index = $proposal
                ->getProposalForm()
                ->getStep()
                ->getTitle()
            ;
        } else {
            $qb->select(
                'cs.id as stepId',
                'pv.position as position',
                'cs.votesLimit as max',
                'cs.votesRanking as votesRanking'
            );
            $index = $proposal
                ->getProposalForm()
                ->getStep()
                ->getId()
            ;
        }

        $qb->leftJoin(join: 'pv.collectStep', alias: 'cs')
            ->andWhere('pv.proposal = :proposal')
            ->andWhere('pv.published = true')
            ->andWhere('pv.isAccounted = 1')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        $results = $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getResult()
        ;
        $data = [];
        $data['votesBySteps'] = [];
        $data['pointsBySteps'] = [];

        foreach ($results as $result) {
            $pointsAvailable = [];
            for ($i = $result['max']; $i > 0; --$i) {
                $pointsAvailable[] = $i;
            }
            $data['votesBySteps'][$result['stepId']] = \count(value: $results);

            if (true === $result['votesRanking'] && null !== $result['position']) {
                if (
                    isset(
                        $data['pointsBySteps'][$result['stepId']],
                        $pointsAvailable[$result['position']]
                    )
                ) {
                    $data['pointsBySteps'][$result['stepId']]
                        += $pointsAvailable[$result['position']];
                } elseif (isset($pointsAvailable[$result['position']])) {
                    $data['pointsBySteps'][$result['stepId']]
                        = $pointsAvailable[$result['position']];
                }
            }
        }

        if (!isset($data['votesBySteps'][$index])) {
            $data['votesBySteps'][$index] = 0;
        }
        if (!isset($data['pointsBySteps'][$index])) {
            $data['pointsBySteps'][$index] = 0;
        }

        return $data;
    }

    private function votesExportQueryBuilder(CollectStep $step): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'v')
            ->join(join: 'v.proposal', alias: 'p')
            ->join(join: 'v.collectStep', alias: 's')
            ->where(predicates: 'v.collectStep = :step')
            ->andWhere('v.isAccounted = 1')
            ->andWhere('v.published = 1')
            ->setParameter(key: 'step', value: $step)
        ;
    }
}
