<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SSO\AbstractSSOConfiguration;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|AbstractSSOConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|AbstractSSOConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method AbstractSSOConfiguration[] findAll()
 *
 * @phpstan-method AbstractSSOConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class AbstractSSOConfigurationRepository extends EntityRepository
{
    public function getPaginated(int $limit, int $offset): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'sso')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function findSsoByType(int $limit, int $offset, string $type): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'sso')
            ->andWhere('sso INSTANCE OF :type')
            ->setParameter(key: 'type', value: $type)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function findASsoByType(string $type): ?AbstractSSOConfiguration
    {
        $qb = $this->createQueryBuilder(alias: 'sso')
            ->andWhere('sso INSTANCE OF :type')
            ->setParameter(key: 'type', value: $type)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getPublicList(): array
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'name', alias: 'name');
        $rsm->addScalarResult(columnName: 'ssoType', alias: 'ssoType');
        $query = $this->getEntityManager()->createNativeQuery(
            sql: '
            SELECT name, ssoType
            FROM sso_configuration
            WHERE enabled = 1
        ',
            rsm: $rsm
        );

        return $query->getResult(hydrationMode: AbstractQuery::HYDRATE_ARRAY);
    }

    public function findOneByType(string $type, ?bool $isEnabled = null): ?AbstractSSOConfiguration
    {
        $qb = $this->createQueryBuilder(alias: 'sso')
            ->andWhere('sso INSTANCE OF :type')
            ->setParameters(parameters: ['type' => $type])
        ;

        if (true === $isEnabled || false === $isEnabled) {
            $qb->andWhere('sso.enabled = :enabled')
                ->setParameter(key: 'enabled', value: $isEnabled)
            ;
        }

        return $qb
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
}
