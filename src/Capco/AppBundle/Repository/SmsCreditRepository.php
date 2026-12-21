<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SmsCredit;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SmsCredit find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SmsCredit findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SmsCredit[] findAll()
 *
 * @phpstan-method SmsCredit[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SmsCreditRepository extends EntityRepository
{
    public function findPaginated(int $offset, int $limit): array
    {
        return $this->createQueryBuilder(alias: 's')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()->getResult()
        ;
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 's')
            ->select(select: 'count(s.id)')
            ->getQuery()->getSingleScalarResult()
        ;
    }

    public function sumAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 's')
            ->select(select: 'sum(s.amount)')
            ->getQuery()->getSingleScalarResult()
        ;
    }

    public function findMostRecent(): ?SmsCredit
    {
        return $this->createQueryBuilder(alias: 's')
            ->orderBy(sort: 's.createdAt', order: 'DESC')
            ->getQuery()
            ->setMaxResults(maxResults: 1)
            ->getOneOrNullResult()
        ;
    }
}
