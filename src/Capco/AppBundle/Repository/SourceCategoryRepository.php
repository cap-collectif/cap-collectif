<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SourceCategory;
use Doctrine\ORM\EntityRepository;

class SourceCategoryRepository extends EntityRepository
{
    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 'sc')
            ->select(select: 'count(sc.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return array<int, SourceCategory>
     */
    public function findAllPaginated(?int $offset = null, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'sc')->addOrderBy(sort: 'sc.createdAt', order: 'ASC');

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }
}
