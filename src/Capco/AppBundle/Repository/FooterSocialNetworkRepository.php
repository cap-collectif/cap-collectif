<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\FooterSocialNetwork;
use Doctrine\ORM\EntityRepository;

/**
 * FooterSocialNetworkRepository.
 */
class FooterSocialNetworkRepository extends EntityRepository
{
    /**
     * @return string
     */
    public static function getEnabledCacheKey()
    {
        return 'FooterSocialNetworkRepository_getEnabled_resultcache_';
    }

    public function getEnabled(bool $useCache = true): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->select(select: 's.title, s.link, s.style')
            ->andWhere('s.isEnabled = :enabled')
            ->addOrderBy(sort: 's.position', order: 'ASC')
            ->setParameter(key: 'enabled', value: true)
        ;

        $query = $qb->getQuery()->useQueryCache(bool: true);
        if ($useCache) {
            $query->enableResultCache(lifetime: 60, resultCacheId: self::getEnabledCacheKey());
        }

        return $query->getArrayResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 's')
            ->select(select: 'COUNT(s.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getNextPosition(): int
    {
        $maxPosition = $this->createQueryBuilder(alias: 's')
            ->select(select: 'MAX(s.position)')
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return null === $maxPosition ? 0 : ((int) $maxPosition + 1);
    }

    /**
     * @return FooterSocialNetwork[]
     */
    public function getWithPagination(?int $offset = null, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder(alias: 's')->addOrderBy(sort: 's.position', order: 'ASC');

        if (null !== $offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }
}
