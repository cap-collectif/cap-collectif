<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\HttpRedirect;
use Doctrine\ORM\EntityRepository;

class HttpRedirectRepository extends EntityRepository
{
    /**
     * @return HttpRedirect[]
     */
    public function getPaginated(?int $offset = null, ?int $limit = null): array
    {
        $queryBuilder = $this->createQueryBuilder(alias: 'redirect')
            ->orderBy(sort: 'redirect.createdAt', order: 'DESC')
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
        return (int) $this->createQueryBuilder(alias: 'redirect')
            ->select(select: 'COUNT(redirect.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function findMatching(string $pathWithoutQuery, ?string $pathWithQuery = null): ?HttpRedirect
    {
        $candidates = array_values(array: array_filter(array: [$pathWithQuery, $pathWithoutQuery]));
        if (empty($candidates)) {
            return null;
        }

        $queryBuilder = $this->createQueryBuilder(alias: 'redirect')
            ->andWhere('redirect.sourceUrl IN (:candidates)')
            ->setParameter(key: 'candidates', value: $candidates)
            ->setMaxResults(maxResults: 1)
        ;

        if ($pathWithQuery) {
            $queryBuilder
                ->addSelect(select: 'CASE WHEN redirect.sourceUrl = :pathWithQuery THEN 1 ELSE 0 END AS HIDDEN orderByQuery')
                ->setParameter(key: 'pathWithQuery', value: $pathWithQuery)
                ->orderBy(sort: 'orderByQuery', order: 'DESC')
            ;
        }

        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    public function isSourceUrlUsed(string $sourceUrl, ?string $excludeId = null): bool
    {
        $queryBuilder = $this->createQueryBuilder(alias: 'redirect')
            ->select(select: 'COUNT(redirect.id)')
            ->andWhere('redirect.sourceUrl = :sourceUrl')
            ->setParameter(key: 'sourceUrl', value: $sourceUrl)
        ;

        if ($excludeId) {
            $queryBuilder
                ->andWhere('redirect.id != :excludeId')
                ->setParameter(key: 'excludeId', value: $excludeId)
            ;
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult() > 0;
    }
}
