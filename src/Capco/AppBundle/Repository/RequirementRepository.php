<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Doctrine\ORM\EntityRepository;

class RequirementRepository extends EntityRepository
{
    public function getByStep(AbstractStep $step): array
    {
        $requirements = $this->createQueryBuilder(alias: 'r')
            ->andWhere('r.step = :step')
            ->addOrderBy(sort: 'r.position', order: 'ASC')
            ->setParameter(key: 'step', value: $step)
            ->getQuery()
            ->getResult()
        ;

        $prioritizedRequirements = array_filter(array: $requirements, callback: fn ($requirement) => true === \in_array(needle: $requirement->getType(), haystack: Requirement::$PRIORITIZED_REQUIREMENTS));

        if (\count(value: $prioritizedRequirements) <= 0) {
            return $requirements;
        }

        $remainingRequirements = array_filter(array: $requirements, callback: fn ($requirement) => false === \in_array(needle: $requirement->getType(), haystack: Requirement::$PRIORITIZED_REQUIREMENTS));

        usort(array: $prioritizedRequirements, callback: function ($a, $b) {
            $aIndex = array_search(needle: $a->getType(), haystack: Requirement::$PRIORITIZED_REQUIREMENTS);
            $bIndex = array_search(needle: $b->getType(), haystack: Requirement::$PRIORITIZED_REQUIREMENTS);

            if (false !== $aIndex && false !== $bIndex) {
                return $aIndex - $bIndex;
            }

            if (false !== $aIndex || false !== $bIndex) {
                return -1;
            }

            return 0;
        });

        return array_merge($prioritizedRequirements, $remainingRequirements);
    }
}
