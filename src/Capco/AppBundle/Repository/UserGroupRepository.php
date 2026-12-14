<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\UserGroup;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

class UserGroupRepository extends EntityRepository
{
    public function countAllByUser(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'ug');
        $qb->select(select: 'count(DISTINCT ug)')
            ->andWhere('ug.user = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return UserGroup[]
     */
    public function findAllUserGroupsPaginated(int $offset = 0, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder(alias: 'ug')
            ->leftJoin(join: 'ug.group', alias: 'g')
            ->leftJoin(join: 'ug.user', alias: 'u')
            ->groupBy(groupBy: 'g.id')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @param string[] $userIds
     *
     * @return UserGroup[]
     */
    public function findUsersByGroup(array $userIds, string $groupId): array
    {
        $qb = $this->createQueryBuilder(alias: 'ug')
            ->where(predicates: 'ug.user IN (:users)')
            ->andWhere('ug.group = :groupId')
            ->setParameters(parameters: [
                'users' => $userIds,
                'groupId' => $groupId,
            ])
        ;

        return $qb->getQuery()->getResult();
    }
}
