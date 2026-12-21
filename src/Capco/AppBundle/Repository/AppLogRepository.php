<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Enum\OrderDirection;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;

/**
 * @method null|AppLog find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|AppLog findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method AppLog[] findAll()
 *
 * @phpstan-method AppLog[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class AppLogRepository extends EntityRepository
{
    /**
     * @param array{field: null|string, direction: null|string}              $direction
     * @param null|array{startedAt: null|\DateTime, endedAt: null|\DateTime} $dateRange
     *
     * @return object[]
     */
    public function search(
        array $direction,
        ?string $term = null,
        ?string $actionType = null,
        ?string $userRole = null,
        ?array $dateRange = null,
        int $first = 0,
        int $limit = 100,
    ): array {
        $qb = $this
            ->createQueryBuilder(alias: 'l')
            ->distinct()
            ->select('l', 'u')
            ->join(join: 'l.user', alias: 'u')
        ;

        if (null !== $term) {
            $orGroup = $qb->expr()->orX(
                $qb->expr()->like(x: 'l.description', y: ':description'),
                $qb->expr()->like(x: 'l.ip', y: ':ip'),
                $qb->expr()->like(x: 'u.username', y: ':username'),
                $qb->expr()->like(x: 'u.email', y: ':email')
            );

            $qb->andWhere($orGroup)
                ->setParameters(parameters: [
                    ':description' => '%' . $term . '%',
                    ':ip' => '%' . $term . '%',
                    ':username' => '%' . $term . '%',
                    ':email' => '%' . $term . '%',
                ])
            ;
        }

        if (null !== $actionType) {
            $qb
                ->andWhere('l.actionType = :actionType')
                ->setParameter(key: ':actionType', value: $actionType)
            ;
        }

        if (null !== $userRole) {
            $qb->leftJoin(join: OrganizationMember::class, alias: 'om', conditionType: 'WITH', condition: 'om.user = u');

            $qb->andWhere(
                $qb->expr()->andX(
                    x: $qb->expr()->orX(
                        $qb->expr()->like(x: 'u.roles', y: ':userRole'),
                        'om.role = :organizationRole'
                    )
                )
            )
                ->setParameter(key: ':userRole', value: '%' . $userRole . '%')
                ->setParameter(key: ':organizationRole', value: $userRole)
            ;
        }

        if (isset($dateRange['startedAt'])) {
            $qb
                ->andWhere('l.createdAt >= :startedAt')
                ->setParameter(key: ':startedAt', value: $dateRange['startedAt'])
            ;
        }

        if (isset($dateRange['endedAt'])) {
            $qb
                ->andWhere('l.createdAt <= :endedAt')
                ->setParameter(key: ':endedAt', value: $dateRange['endedAt'])
            ;
        }

        $directionField = $direction['field'];

        $orderByField = \constant(name: "Capco\\AppBundle\\Enum\\AppLogOrderField::{$directionField}");

        return $qb
            ->orderBy(sort: sprintf('l.%s', $orderByField), order: $direction['direction'])
            ->setFirstResult(firstResult: $first)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getArrayResult()
        ;
    }

    public function getTotalCount(): int
    {
        return (int) $this
            ->createQueryBuilder(alias: 'l')
            ->select(select: 'COUNT(l)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasNewLogs(\DateTime $oldestCreateDate): bool
    {
        $qbd = $this->createQueryBuilder(alias: 'l')
            ->select(select: 'COUNT(l.id)')
            ->where(predicates: 'l.createdAt > :oldestCreateDate')
            ->setParameter(key: ':oldestCreateDate', value: $oldestCreateDate)
            ->getQuery()
        ;

        return $qbd->getSingleScalarResult() > 0;
    }

    /**
     * @return AppLog[]
     */
    public function findAllLogsPaginated(string $locale, int $offset = 0, int $limit = 100): array
    {
        return $this->createQueryBuilder(alias: 'l')
            ->orderBy(sort: 'l.createdAt', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getOldestLogDate(): \DateTime
    {
        return $this->getLogDateByOrder();
    }

    public function getNewestLogDate(): \DateTime
    {
        return $this->getLogDateByOrder(direction: OrderDirection::DESC);
    }

    private function getLogDateByOrder(string $direction = OrderDirection::ASC): \DateTime
    {
        $qb = $this->createQueryBuilder(alias: 'l')
            ->select(select: 'l.createdAt')
            ->orderBy(sort: 'l.createdAt', order: $direction)
            ->setMaxResults(maxResults: 1)
        ;

        try {
            /** @var string $date */
            $date = $qb->getQuery()->getSingleScalarResult();

            return new \DateTime(datetime: $date);
        } catch (NoResultException) {
            return new \DateTime();
        }
    }
}
