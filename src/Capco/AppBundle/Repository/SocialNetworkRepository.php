<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SocialNetwork;
use Doctrine\ORM\EntityRepository;

/**
 * SocialNetworkRepository.
 */
class SocialNetworkRepository extends EntityRepository
{
    /**
     * get all social network enabled.
     *
     * @return array
     */
    public function getEnabled()
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->leftJoin(join: 's.media', alias: 'm')
            ->addSelect(select: 'm')
            ->andWhere('s.isEnabled = :isEnabled')
            ->addOrderBy(sort: 's.position', order: 'ASC')
            ->setParameter(key: 'isEnabled', value: true)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return SocialNetwork[]
     */
    public function getPaginated(?int $offset = null, ?int $limit = null): array
    {
        $queryBuilder = $this->createQueryBuilder(alias: 's')
            ->orderBy(sort: 's.position', order: 'ASC')
        ;

        if (null !== $offset) {
            $queryBuilder->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $queryBuilder->setMaxResults(maxResults: $limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 's')
            ->select(select: 'COUNT(s.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }
}
