<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AbstractLogicJumpCondition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method null|AbstractLogicJumpCondition find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|AbstractLogicJumpCondition findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method AbstractLogicJumpCondition[] findAll()
 *
 * @phpstan-method AbstractLogicJumpCondition[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class AbstractLogicJumpConditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct(registry: $registry, entityClass: AbstractLogicJumpCondition::class);
    }
}
