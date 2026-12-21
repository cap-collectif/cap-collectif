<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class ProjectTypeRepository extends EntityRepository
{
    /**
     * @return string
     */
    public static function findAllCacheKey()
    {
        return 'ProjectTypeRepository_findAll_resultcache_';
    }

    public function findAll()
    {
        return $this->createQueryBuilder(alias: 'p')
            ->orderBy(sort: 'p.slug', order: 'ASC')
            ->getQuery()
            ->useQueryCache(bool: true)
            ->enableResultCache(lifetime: 60, resultCacheId: self::findAllCacheKey())
            ->getArrayResult()
        ;
    }
}
