<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|Mediator find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Mediator findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Mediator[] findAll()
 *
 * @phpstan-method Mediator[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class MediatorRepository extends EntityRepository
{
    public function findByUsernameAndStep(string $username, AbstractStep $step): array
    {
        $qb = $this->createQueryBuilder(alias: 'm')
            ->join(join: 'm.user', alias: 'u')
            ->where(predicates: 'u.username LIKE :username')
            ->andWhere('m.step = :step')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'username', value: "%{$username}%")
        ;

        return $qb->getQuery()->getResult();
    }
}
