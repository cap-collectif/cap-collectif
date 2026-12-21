<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Enum\SmsOrdersFilters;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SmsOrder find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SmsOrder findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SmsOrder[] findAll()
 *
 * @phpstan-method SmsOrder[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SmsOrderRepository extends EntityRepository
{
    public function findPaginated(int $offset, int $limit, ?string $filter = null): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if (SmsOrdersFilters::PROCESSED === $filter || SmsOrdersFilters::UNPROCESSED === $filter) {
            $filterValue = SmsOrdersFilters::PROCESSED === $filter;
            $qb->where(predicates: 's.isProcessed = :isProcessed');
            $qb->setParameter(key: 'isProcessed', value: $filterValue);
        }

        return $qb
            ->getQuery()->getResult()
        ;
    }

    public function countAll(?string $filter = null): int
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->select(select: 'count(s.id)')
        ;

        if (SmsOrdersFilters::PROCESSED === $filter || SmsOrdersFilters::UNPROCESSED === $filter) {
            $filterValue = SmsOrdersFilters::PROCESSED === $filter;
            $qb->where(predicates: 's.isProcessed = :isProcessed');
            $qb->setParameter(key: 'isProcessed', value: $filterValue);
        }

        return $qb->getQuery()->getSingleScalarResult();
    }
}
