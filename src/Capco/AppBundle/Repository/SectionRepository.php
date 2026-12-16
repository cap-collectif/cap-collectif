<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * SectionRepository.
 */
class SectionRepository extends EntityRepository implements PositionableRepository
{
    /**
     * Get all sections ordered by position.
     *
     * @return mixed
     */
    public function getAllOrderedByPosition()
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->addSelect('step', 'pas', 'project')
            ->leftJoin(join: 's.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'project')
            ->orderBy(sort: 's.position', order: 'ASC')
            // Sections can share a position: same tie-break as the back-office list, so moves are predictable
            ->addOrderBy(sort: 's.id', order: 'ASC')
        ;

        return $qb->getQuery()->execute();
    }

    /**
     * Get all enabled sections ordered by position.
     *
     * @return mixed
     */
    public function getEnabledOrderedByPosition()
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('step', 'pas', 'project')
            ->leftJoin(join: 's.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'project')
            ->orderBy(sort: 's.position', order: 'ASC')
        ;

        return $qb->getQuery()->execute();
    }

    /**
     * @return QueryBuilder
     */
    protected function getIsEnabledQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 's')
            ->andWhere('s.enabled = :enabled')
            ->setParameter(key: 'enabled', value: true)
        ;
    }
}
