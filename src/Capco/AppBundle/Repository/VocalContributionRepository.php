<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\VocalContribution;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|VocalContribution find($id, $lockMode = null, $lockVersion = null)
 * @method null|VocalContribution findOneBy(array<mixed> $criteria, array<null|string> $orderBy = null)
 * @method VocalContribution[]    findAll()
 * @method VocalContribution[]    findBy(array<mixed> $criteria, array<null|string> $orderBy = null, $limit = null, $offset = null)
 */
class VocalContributionRepository extends EntityRepository
{
    /**
     * @return array<int, VocalContribution>
     */
    public function findForAdmin(?string $status, int $offset, int $limit): array
    {
        $queryBuilder = $this->createQueryBuilder(alias: 'v')
            ->leftJoin(join: 'v.user', alias: 'u')->addSelect(select: 'u')
            ->leftJoin(join: 'v.participant', alias: 'p')->addSelect(select: 'p')
            ->leftJoin(join: 'v.media', alias: 'm')->addSelect(select: 'm')
            ->orderBy(sort: 'v.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'v.id', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        if (null !== $status) {
            $queryBuilder
                ->andWhere('v.completionStatus = :status')
                ->setParameter(key: 'status', value: $status)
            ;
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function countForAdmin(?string $status): int
    {
        $queryBuilder = $this->createQueryBuilder(alias: 'v')
            ->select(select: 'COUNT(v.id)')
        ;

        if (null !== $status) {
            $queryBuilder
                ->andWhere('v.completionStatus = :status')
                ->setParameter(key: 'status', value: $status)
            ;
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }
}
