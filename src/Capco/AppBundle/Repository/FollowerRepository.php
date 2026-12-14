<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class FollowerRepository extends EntityRepository
{
    public function getByProposalIdsAndUser(array $ids, User $user): array
    {
        return $this->createQueryBuilder(alias: 'f')
            ->andWhere('f.user = :user')
            ->andWhere('f.proposal IN (:ids)')
            ->setParameter(key: 'user', value: $user)
            ->setParameter(key: 'ids', value: $ids)
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getResult()
        ;
    }

    public function countFollowersOfProposal(Proposal $proposal): int
    {
        $query = $this->createQueryBuilder(alias: 'f')
            ->select(select: 'count(f.id)')
            ->join(join: 'f.proposal', alias: 'p')
            ->join(join: 'f.user', alias: 'u')
            ->andWhere('p.id = :proposalId')
            ->setParameter(key: 'proposalId', value: $proposal->getId())
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowersOfGlobalDistrict(GlobalDistrict $globalDistrict): int
    {
        $query = $this->createQueryBuilder(alias: 'f')
            ->select(select: 'count(f.id)')
            ->join(join: 'f.globalDistrict', alias: 'p')
            ->join(join: 'f.user', alias: 'u')
            ->andWhere('p.id = :districtId')
            ->setParameter(key: 'districtId', value: $globalDistrict->getId())
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowersOfOpinion(Opinion $opinion): int
    {
        $query = $this->createQueryBuilder(alias: 'f')
            ->select(select: 'count(f.id)')
            ->join(join: 'f.opinion', alias: 'o')
            ->join(join: 'f.user', alias: 'u')
            ->andWhere('o.id = :opinionId')
            ->setParameter(key: 'opinionId', value: $opinion->getId())
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowersOfOpinionVersion(OpinionVersion $version): int
    {
        $qb = $this->createQueryBuilder(alias: 'f');
        $qb->select(select: $qb->expr()->count(x: 'f.id'))
            ->leftJoin(join: 'f.opinionVersion', alias: 'ov')
            ->where(predicates: $qb->expr()->eq(x: 'ov.id', y: ':versionId'))
            ->setParameter(key: ':versionId', value: $version->getId())
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getByCriteriaOrdered(
        array $criteria,
        array $orderBy,
        $limit = 32,
        $offset = 0
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->join(join: 'f.user', alias: 'u')
        ;

        if (isset($criteria['proposal'])) {
            $qb->andWhere('p.id = :proposalId')->setParameter(
                key: 'proposalId',
                value: $criteria['proposal']->getId()
            );
        }

        $sortField = array_keys(array: $orderBy)[0];
        $direction = $orderBy[$sortField];

        match ($sortField) {
            'NAME', 'USERNAME' => $qb->addOrderBy(sort: 'u.username', order: $direction),
            'RANDOM' => $qb->addSelect(select: 'RAND() as HIDDEN rand')->addOrderBy(sort: 'rand'),
            default => $qb->addOrderBy(sort: 'u.username', order: $direction),
        };
        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->useQueryCache(bool: true)
        ;

        return new Paginator(query: $query);
    }

    public function findAllWhereProposalDeleteAtIsNull(): array
    {
        $qb = $this->createQueryBuilder(alias: 'f')
            ->leftJoin(join: 'f.proposal', alias: 'p')
            ->join(join: 'f.user', alias: 'u')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('f.proposal IS NOT NULL')
        ;
        $this->filterAnonymizedUsers(qb: $qb);

        return $qb->getQuery()->getResult();
    }

    /**
     * Find All the followers with published opinion.
     */
    public function findAllWithOpinion(): array
    {
        $qd = $this->createQueryBuilder(alias: 'f')
            ->leftJoin(join: 'f.opinion', alias: 'o')
            ->join(join: 'f.user', alias: 'u')
            ->andWhere('f.opinion IS NOT NULL')
            ->andWhere('o.published = 1')
        ;
        $this->filterAnonymizedUsers(qb: $qd);

        return $qd->getQuery()->getResult();
    }

    private function filterAnonymizedUsers(QueryBuilder $qb): void
    {
        $qb->andWhere('u.anonymizedAt IS NULL');
    }
}
