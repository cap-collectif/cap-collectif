<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Entity\Steps\CollectStep;

trait ProposalCollectVoteRepositoryTrait
{
    public function countPublishedCollectVoteByStep(
        CollectStep $step,
        bool $onlyAccounted,
    ): int {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.collectStep = :step')
            ->innerJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('pv.published = 1')
            ->andWhere('proposal.draft = 0')
            ->andWhere('proposal.trashedAt IS NULL')
            ->andWhere('proposal.published = 1')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($onlyAccounted) {
            $qb->andWhere('pv.isAccounted = 1');
        }

        $qb->select(select: 'COUNT(DISTINCT pv.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @return array<int, int> */
    public function getPublishedCollectVoteByStep(
        CollectStep $step,
        bool $onlyAccounted,
    ): array {
        $qb = $this->createQueryBuilder(alias: 'pv')
            ->andWhere('pv.collectStep = :step')
            ->innerJoin(join: 'pv.proposal', alias: 'proposal')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('pv.published = 1')
            ->andWhere('proposal.draft = 0')
            ->andWhere('proposal.trashedAt IS NULL')
            ->andWhere('proposal.published = 1')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($onlyAccounted) {
            $qb->andWhere('pv.isAccounted = 1');
        }

        $qb->select(select: 'DISTINCT pv.id');

        $mappedValues = [];

        foreach ($qb->getQuery()->getResult() as $row) {
            $mappedValues[] = (int) $row['id'];
        }

        return $mappedValues;
    }
}
