<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProposalStepPaperVoteCounter;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|ProposalStepPaperVoteCounter find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ProposalStepPaperVoteCounter findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ProposalStepPaperVoteCounter[] findAll()
 *
 * @phpstan-method ProposalStepPaperVoteCounter[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ProposalStepPaperVoteCounterRepository extends EntityRepository
{
    public function countVotesByProject(Project $project): int
    {
        $qb = $this->createByProjectQueryBuilder(project: $project)->select(select: 'SUM(pspvc.totalCount)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countPointsByProject(Project $project): int
    {
        $qb = $this->createByProjectQueryBuilder(project: $project)->select(select: 'SUM(pspvc.totalPointsCount)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return $this->createQueryBuilder(alias: 'pspvc')
            ->select(select: 'SUM(pspvc.totalCount)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0
        ;
    }

    private function createByProjectQueryBuilder(Project $project): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'pspvc')
            ->leftJoin(join: 'pspvc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'project')
            ->andWhere('pas.project = :project')
            ->setParameter(key: 'project', value: $project)
        ;
    }
}
