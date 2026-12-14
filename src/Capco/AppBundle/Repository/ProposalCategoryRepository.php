<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Steps\CollectStep;
use Doctrine\ORM\EntityRepository;

class ProposalCategoryRepository extends EntityRepository
{
    public function hydrateFromIdsOrdered(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'pc');
        $qb->addOrderBy(sort: 'FIELD(pc.id, :ids)')
            ->where(predicates: 'pc.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getCategoriesWithProposalsCountForStep(CollectStep $step, $limit = null)
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'c.name as name')
            ->addSelect(select: 'c.id as id')
            ->addSelect(
                select: '(
                SELECT COUNT(p.id) as pCount
                FROM CapcoAppBundle:Proposal p
                LEFT JOIN p.proposalForm pf
                LEFT JOIN p.category pc
                WHERE pf.step = :step
                AND pc.id = c.id
                AND p.trashedAt IS NULL
                AND p.draft = false
            ) as value'
            )
            ->setParameter(key: 'step', value: $step)
            ->orderBy(sort: 'value', order: 'DESC')
        ;
        if ($step->getProposalForm()) {
            $qb->andWhere('c.form = :form')->setParameter(key: 'form', value: $step->getProposalForm());
        }

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function countAll(): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')->select(select: 'COUNT(c.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }
}
