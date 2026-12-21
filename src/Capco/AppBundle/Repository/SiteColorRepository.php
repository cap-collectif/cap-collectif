<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class SiteColorRepository extends EntityRepository
{
    /**
     * @return string
     */
    public static function getValuesIfEnabledCacheKey()
    {
        return 'SiteColorRepository_getValuesIfEnabled_resultcache_';
    }

    public function getValuesIfEnabled()
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->from(from: $this->getClassName(), alias: 'p', indexBy: 'p.keyname')
            ->select('p.value', 'p.keyname')
            ->andWhere('p.isEnabled = 1')
            ->groupBy(groupBy: 'p.keyname')
            ->getQuery()
            ->useQueryCache(bool: true)
            ->enableResultCache(lifetime: 60, resultCacheId: self::getValuesIfEnabledCacheKey())
            ->getResult()
        ;
    }
}
