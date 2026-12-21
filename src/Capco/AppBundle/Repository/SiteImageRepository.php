<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SiteImage;
use Doctrine\ORM\EntityRepository;

/**
 * @phpstan-method null|SiteImage findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method null|SiteImage find($id, $lockMode = null, $lockVersion = null)
 */
class SiteImageRepository extends EntityRepository
{
    public function getSiteFavicon(): ?SiteImage
    {
        $qb = $this->createQueryBuilder(alias: 'si');

        return $qb
            ->andWhere($qb->expr()->eq(x: 'si.keyname', y: ':keyname'))
            ->setParameter(key: 'keyname', value: 'favicon')
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getAppLogo(): ?SiteImage
    {
        $qb = $this->createQueryBuilder(alias: 'si');

        return $qb
            ->andWhere($qb->expr()->eq(x: 'si.keyname', y: ':keyname'))
            ->setParameter(key: 'keyname', value: 'image.logo')
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * @return string
     */
    public static function getValuesIfEnabledCacheKey()
    {
        return 'SiteImageRepository_getValuesIfEnabled_resultcache_';
    }

    public function getValuesIfEnabled()
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->select('p', 'm')
            ->from(from: $this->getClassName(), alias: 'p', indexBy: 'p.keyname')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->andWhere('p.isEnabled = 1')
            ->groupBy(groupBy: 'p.keyname')
            ->getQuery()
            ->useQueryCache(bool: true)
            ->enableResultCache(lifetime: 60, resultCacheId: self::getValuesIfEnabledCacheKey())
            ->getResult()
        ;
    }
}
