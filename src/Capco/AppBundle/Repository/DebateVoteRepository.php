<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\AppBundle\Enum\ForOrAgainstType;
use Capco\AppBundle\Enum\VoteOrderField;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Log\LoggerInterface;

/**
 * @method null|DebateVote find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateVote findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateVote[] findAll()
 *
 * @phpstan-method DebateVote[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateVoteRepository extends EntityRepository
{
    private LoggerInterface $logger;

    public function setLogger(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function getOneByDebateAndUser(Debate $debate, User $user): ?DebateVote
    {
        try {
            $qb = $this->createQueryBuilder(alias: 'v')
                ->andWhere('v.debate = :debate')
                ->andWhere('v.user = :user')
                ->setParameter(key: 'debate', value: $debate)
                ->setParameter(key: 'user', value: $user)
            ;

            return $qb->getQuery()->getOneOrNullResult();
        } catch (NonUniqueResultException) {
            $this->logger->critical(
                message: 'A user has multiple votes on a debate. This should not happen.',
                context: ['debate' => $debate, 'user' => $user]
            );

            return null;
        }
    }

    public function getUnpublishedByDebateAndUser(
        Debate $debate,
        User $user,
        int $limit,
        int $offset
    ): Paginator {
        $qb = $this->getUnpublishedByDebateAndUserQB(debate: $debate, user: $user)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function countUnpublishedByDebateAndUser(Debate $debate, User $user): int
    {
        $qb = $this->getUnpublishedByDebateAndUserQB(debate: $debate, user: $user)->select(select: 'COUNT(v)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @param array<string, mixed> $orderBy
     */
    public function getByDebate(
        Debate $debate,
        int $limit,
        int $offset,
        array $orderBy,
        ?array $filters = []
    ): Paginator {
        $qb = $this->getByDebateAndFilters(debate: $debate, filters: $filters);

        if (VoteOrderField::PUBLISHED_AT === $orderBy['field']) {
            $qb->addOrderBy(sort: 'v.publishedAt', order: $orderBy['direction']);
        }

        if (VoteOrderField::CREATED_AT === $orderBy['field']) {
            $qb->addOrderBy(sort: 'v.createdAt', order: $orderBy['direction']);
        }

        $qb->setFirstResult(firstResult: $offset);
        $qb->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function getPublishedByAuthor(User $author, int $limit, int $offset): Paginator
    {
        $qb = $this->getPublishedByAuthorQB(author: $author)
            ->addOrderBy(sort: 'v.publishedAt', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function countByDebate(Debate $debate, ?array $filters = []): int
    {
        $qb = $this->getByDebateAndFilters(debate: $debate, filters: $filters)->select(select: 'COUNT(v)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countPublishedByAuthor(User $author): int
    {
        $qb = $this->getPublishedByAuthorQB(author: $author)->select(select: 'COUNT(v)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasNewVotes(Debate $debate, \DateTime $oldestUpdateDate): int
    {
        return $this->createQueryBuilder(alias: 'dv')
            ->select(select: 'COUNT(dv.id)')
            ->where(predicates: 'dv.debate = :debate')
            ->andWhere('dv.publishedAt > :oldestUpdateDate')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'oldestUpdateDate', value: $oldestUpdateDate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return array<DebateAnonymousVote|DebateVote>
     */
    public function getDebateVotes(Debate $debate, int $offset, int $limit): array
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'id', alias: 'id');
        $rsm->addScalarResult(columnName: 'vote_type', alias: 'vote_type');

        $sql = <<<'SQL'
                    (SELECT id, 'debate_anonymous_vote' AS vote_type FROM debate_anonymous_vote WHERE debate_id = :debateId)
                        UNION ALL
                    (SELECT id, 'votes' AS vote_type FROM votes WHERE debate_id = :debateId)
                    LIMIT :limit
                    OFFSET :offset;
            SQL;

        $query = $this->getEntityManager()
            ->createNativeQuery(sql: $sql, rsm: $rsm)
        ;

        $results = $query
            ->setParameter(key: 'debateId', value: $debate->getId())
            ->setParameter(key: 'limit', value: $limit)
            ->setParameter(key: 'offset', value: $offset)
            ->getScalarResult()
        ;

        $debateAnonymousVoteIds = [];
        $debateVoteIds = [];
        foreach ($results as $result) {
            if ('debate_anonymous_vote' === $result['vote_type']) {
                $debateAnonymousVoteIds[] = $result['id'];
            } else {
                $debateVoteIds[] = $result['id'];
            }
        }

        $debateAnonymousVotes = $this->getEntityManager()
            ->getRepository(entityName: DebateAnonymousVote::class)
            ->findBy(criteria: ['id' => $debateAnonymousVoteIds])
        ;

        $debateVotes = $this->findBy(criteria: ['id' => $debateVoteIds]);

        return array_merge($debateAnonymousVotes, $debateVotes);
    }

    public function getDebateVoteByUser(User $user, Debate $debate): ?DebateVote
    {
        return $this->createQueryBuilder(alias: 'v')
            ->where(predicates: 'v.debate = :debate')
            ->andWhere('v.user = :user')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    private function getUnpublishedByDebateAndUserQB(Debate $debate, User $user): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'v')
            ->andWhere('v.published = false')
            ->andWhere('v.debate = :debate')
            ->andWhere('v.user = :user')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'user', value: $user)
        ;
    }

    /**
     * @param null|array<string, mixed> $filters
     */
    private function getByDebateAndFilters(Debate $debate, ?array $filters = []): QueryBuilder
    {
        $qb = $this->getByDebateQB(debate: $debate);

        if (isset($filters['type']) && ForOrAgainstType::isValid(value: $filters['type'])) {
            $qb->andWhere('v.type = :type')->setParameter(key: 'type', value: $filters['type']);
        }

        if (isset($filters['isPublished']) && \is_bool(value: $filters['isPublished'])) {
            $qb->andWhere('v.published = :published')->setParameter(
                key: 'published',
                value: $filters['isPublished']
            );
        }

        return $qb;
    }

    private function getByDebateQB(Debate $debate): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'v')
            ->andWhere('v.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;
    }

    private function getPublishedByAuthorQB(User $author): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'v')
            ->andWhere('v.user = :author')
            ->andWhere('v.published = true')
            ->setParameter(key: 'author', value: $author)
        ;
    }
}
