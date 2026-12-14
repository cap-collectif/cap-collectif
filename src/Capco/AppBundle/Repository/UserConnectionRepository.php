<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

class UserConnectionRepository extends EntityRepository
{
    final public const ORDER_BY_COL = 'c.datetime';

    final public const ORDER_BY_DIR = 'ASC';

    public function findByUserId(string $userId): array
    {
        return $this->findByUserRequest(userId: $userId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByUserId(string $userId): int
    {
        $qb = $this->findByUserRequest(userId: $userId)->select(select: 'count(c)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAttemptByEmail(
        string $email,
        int $offset,
        int $limit,
        bool $successful = false,
        bool $lastHour = true
    ): array {
        return $this->findByAttemptRequest(email: $email, successful: $successful, lastHour: $lastHour)
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getResult()
        ;
    }

    public function countAttemptByEmail(
        string $email,
        bool $successful = false,
        bool $lastHour = true
    ): int {
        $qb = $this->findByAttemptRequest(email: $email, successful: $successful, lastHour: $lastHour)->select(select: 'count(c)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countFailedAttemptByEmailInLastHour(string $email): int
    {
        return $this->countAttemptByEmail(email: $email, successful: false, lastHour: true);
    }

    public function countFailedAttemptByEmailAndIPInLastHour(string $email, ?string $ip): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'count(c)')
            ->andWhere('c.email = :email')
            ->andWhere('c.success = :successful')
            ->setParameter(key: 'email', value: $email)
            ->setParameter(key: 'successful', value: false)
            ->orderBy(sort: self::ORDER_BY_COL, order: self::ORDER_BY_DIR)
            ->andWhere('c.datetime BETWEEN :from AND :to')
            ->setParameter(key: 'from', value: new \DateTime(datetime: '-1 hour'))
            ->setParameter(key: 'to', value: new \DateTime())
        ;

        if ($ip) {
            $qb->setParameter(key: 'ip', value: $ip)->andWhere('c.ipAddress = :ip');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function findByUserRequest(string $userId): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'c')
            ->where(predicates: 'c.user = :user')
            ->setParameter(key: 'user', value: $userId)
            ->orderBy(sort: self::ORDER_BY_COL, order: self::ORDER_BY_DIR)
        ;
    }

    private function findByAttemptRequest(
        string $email,
        bool $successful,
        bool $lastHour
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->andWhere('c.email = :email')
            ->andWhere('c.success = :successful')
            ->setParameter(key: 'email', value: $email)
            ->setParameter(key: 'successful', value: $successful)
            ->orderBy(sort: self::ORDER_BY_COL, order: self::ORDER_BY_DIR)
        ;
        if ($lastHour) {
            $qb->andWhere('c.datetime BETWEEN :from AND :to')
                ->setParameter(key: 'from', value: new \DateTime(datetime: '-1 hour'))
                ->setParameter(key: 'to', value: new \DateTime())
            ;
        }

        return $qb;
    }
}
