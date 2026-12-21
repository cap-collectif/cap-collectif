<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Doctrine\Common\Collections\Criteria;

/**
 * @method null|ProjectAbstractStep find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ProjectAbstractStep findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ProjectAbstractStep[] findAll()
 *
 * @phpstan-method ProjectAbstractStep[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ProjectAbstractStepRepository extends AbstractStepRepository
{
    public static function createOrderedByCritera(array $orderings): Criteria
    {
        return Criteria::create()->orderBy(orderings: $orderings);
    }
}
