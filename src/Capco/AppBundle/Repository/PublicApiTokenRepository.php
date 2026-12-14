<?php

namespace Capco\AppBundle\Repository;

use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

class PublicApiTokenRepository extends EntityRepository
{
    public function findPublicApiTokensByUser(User $user): iterable
    {
        return $this->createQueryBuilder(alias: 't')
            ->where(predicates: 't.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getResult()
        ;
    }
}
