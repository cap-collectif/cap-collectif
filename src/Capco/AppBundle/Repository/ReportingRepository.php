<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Model\Contribution;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ReportingRepository extends EntityRepository
{
    public function countByDebateArgumentAndUser(DebateArgument $argument, User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->select(select: 'count(DISTINCT r)')
            ->andWhere('r.Reporter = :user')
            ->setParameter(key: 'user', value: $user)
        ;
        $qb->andWhere('r.debateArgument = :argument')->setParameter(key: 'argument', value: $argument);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getByProposal(
        Proposal $proposal,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere('r.proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countAllByUser(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->select(select: 'count(DISTINCT r)')
            ->andWhere('r.Reporter = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByUser(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->andWhere('r.Reporter = :user')->setParameter(key: 'user', value: $user);

        return $qb->getQuery()->getResult();
    }

    public function countForProposal(Proposal $proposal): int
    {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countForComment(Comment $comment): int
    {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.Comment = :comment')
            ->setParameter(key: 'comment', value: $comment)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByComment(
        Comment $comment,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere('r.Comment = :comment')
            ->setParameter(key: 'comment', value: $comment)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function getByOpinion(
        Opinion $opinion,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere('r.Opinion = :opinion')
            ->setParameter(key: 'opinion', value: $opinion)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countForOpinion(Opinion $opinion): int
    {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.Opinion = :opinion')
            ->setParameter(key: 'opinion', value: $opinion)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByOpinionVersion(
        OpinionVersion $opinionVersion,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere('r.opinionVersion = :opinionVersion')
            ->setParameter(key: 'opinionVersion', value: $opinionVersion)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countForOpinionVersion(OpinionVersion $opinionVersion): int
    {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.opinionVersion = :opinionVersion')
            ->setParameter(key: 'opinionVersion', value: $opinionVersion)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByDebateArgument(
        DebateArgument $debateArgument,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere('r.debateArgument = :debateArgument')
            ->setParameter(key: 'debateArgument', value: $debateArgument)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countForDebateArgument(DebateArgument $debateArgument): int
    {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.debateArgument = :debateArgument')
            ->setParameter(key: 'debateArgument', value: $debateArgument)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getRecentOrdered(): array
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->select(select: 'r, u, o, ov, s, a, c, p')
            ->leftJoin(join: 'r.Reporter', alias: 'u')
            ->leftJoin(join: 'r.Opinion', alias: 'o')
            ->leftJoin(join: 'r.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'r.Source', alias: 's')
            ->leftJoin(join: 'r.Argument', alias: 'a')
            ->leftJoin(join: 'r.Comment', alias: 'c')
            ->leftJoin(join: 'r.proposal', alias: 'p')
            ->addOrderBy(sort: 'r.createdAt', order: 'DESC')
        ;

        return $qb->getQuery()->execute();
    }

    /**
     * @return Reporting[]
     */
    public function getRecentPaginated(int $offset, int $limit): array
    {
        // Only many-to-one joins: the SQL limit counts reportings, not joined rows.
        return $this->createQueryBuilder(alias: 'r')
            ->select(select: 'r, u, o, ov, s, a, c, p, da')
            ->leftJoin(join: 'r.Reporter', alias: 'u')
            ->leftJoin(join: 'r.Opinion', alias: 'o')
            ->leftJoin(join: 'r.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'r.Source', alias: 's')
            ->leftJoin(join: 'r.Argument', alias: 'a')
            ->leftJoin(join: 'r.Comment', alias: 'c')
            ->leftJoin(join: 'r.proposal', alias: 'p')
            ->leftJoin(join: 'r.debateArgument', alias: 'da')
            ->addOrderBy(sort: 'r.createdAt', order: 'DESC')
            // Tie-breaker: several reportings can share the same creation date.
            ->addOrderBy(sort: 'r.id', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getByContributionType(
        Contribution $contribution,
        string $contributionType,
        int $offset,
        int $limit,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'r');

        $qb->andWhere("r.{$contributionType} = :contribution")
            ->setParameter(key: 'contribution', value: $contribution)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'r.createdAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countForContributionType(
        Contribution $contribution,
        string $contributionType
    ): int {
        return (int) $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->andWhere("r.{$contributionType} = :contribution")
            ->setParameter(key: 'contribution', value: $contribution)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return iterable<Reporting>
     */
    public function findByProposal(Proposal $proposal): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->where(predicates: 'r.proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        return $qb->getQuery()->toIterable();
    }

    /**
     * @return iterable<Reporting>
     */
    public function findByComment(Comment $comment): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->where(predicates: 'r.Comment = :comment')
            ->setParameter(key: 'comment', value: $comment)
        ;

        return $qb->getQuery()->toIterable();
    }
}
