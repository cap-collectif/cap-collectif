<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SiteParameter;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\Expr\Join;

/**
 * @method null|SiteParameter findOneBy(array<mixed> $criteria, array<null|string> $orderBy = null)
 * @method SiteParameter[]    findBy(array<mixed> $criteria, array<null|string> $orderBy = null, $limit = null, $offset = null)
 */
class SiteParameterRepository extends EntityRepository
{
    final public const REGISTRATION_PAGE_CODE_KEYNAME = 'registration.customcode';

    public static function getValuesIfEnabledCacheKey(string $locale): string
    {
        return 'SiteParameterRepository_getValuesIfEnabled_resultcache_' . $locale;
    }

    public static function getValueCacheKey(string $locale, string $keyname): string
    {
        return 'SiteParameterRepository_getValue_resultcache_' . $locale . $keyname;
    }

    /**
     * @return SiteParameter[]
     */
    public function getValues(string $locale): array
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->from(from: $this->getClassName(), alias: 'p', indexBy: 'p.keyname')
            ->leftJoin(join: 'p.translations', alias: 't', conditionType: Join::WITH, condition: 't.locale = :locale')
            ->select('p', 't')
            ->andWhere('p.isEnabled = 1')
            ->groupBy(groupBy: 'p.keyname')
            ->setParameter(key: 'locale', value: $locale)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getValue(string $keyname, string $locale): ?string
    {
        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->from(from: $this->getClassName(), alias: 'p')
            ->andWhere('p.isEnabled = 1')
            ->andWhere('p.keyname = :keyname')
            ->setParameter(key: 'keyname', value: $keyname)
        ;

        if (\in_array(needle: $keyname, haystack: SiteParameter::NOT_TRANSLATABLE)) {
            $qb->select(select: 'p.value');
        } else {
            $qb->select(select: 't.value')
                ->leftJoin(join: 'p.translations', alias: 't', conditionType: Join::WITH, condition: 't.locale = :locale')
                ->setParameter(key: 'locale', value: $locale)
            ;
        }

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->enableResultCache(lifetime: 60, resultCacheId: self::getValueCacheKey(locale: $locale, keyname: $keyname))
            ->getSingleResult()['value']
        ;
    }
}
