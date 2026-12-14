<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\NewsletterSubscription;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends EntityRepository<NewsletterSubscription>
 */
class NewsletterSubscriptionRepository extends EntityRepository
{
    /**
     * @return NewsletterSubscription[]
     */
    public function getPaginated(?string $search = null, ?int $offset = null, ?int $limit = null): array
    {
        $qb = $this->getSearchQueryBuilder(search: $search)
            ->orderBy(sort: 'ns.email', order: 'ASC')
            ->addOrderBy(sort: 'ns.id', order: 'ASC')
        ;

        if (null !== $offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countAll(?string $search = null): int
    {
        return (int) $this->getSearchQueryBuilder(search: $search)
            ->select(select: 'COUNT(ns.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return iterable<NewsletterSubscription>
     */
    public function iterateAllOrderedByEmail(): iterable
    {
        return $this->createQueryBuilder(alias: 'ns')
            ->orderBy(sort: 'ns.email', order: 'ASC')
            ->getQuery()
            ->toIterable()
        ;
    }

    private function getSearchQueryBuilder(?string $search): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'ns');

        if (null !== $search && '' !== trim(string: $search)) {
            $qb->andWhere('ns.email LIKE :search')->setParameter(key: 'search', value: '%' . addcslashes(string: trim(string: $search), characters: '%_') . '%');
        }

        return $qb;
    }
}
