<?php

namespace Capco\AppBundle\Repository;

use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

class UserArchiveRepository extends EntityRepository
{
    public function getLastForUser(User $user)
    {
        return $this->createQueryBuilder(alias: 'ua')
            ->andWhere('ua.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->addOrderBy(sort: 'ua.requestedAt', order: 'DESC')
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getArchivesToDelete(\DateTime $date): array
    {
        return $this->createQueryBuilder(alias: 'ua')
            ->andWhere('ua.requestedAt <= :date')
            ->andWhere('ua.ready = 1')
            ->andWhere('ua.deletedAt IS NULL')
            ->setParameter(key: 'date', value: $date)
            ->getQuery()
            ->execute()
        ;
    }
}
