<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\Entity\Project;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|DebateAnonymousVote find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateAnonymousVote findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateAnonymousVote[] findAll()
 *
 * @phpstan-method DebateAnonymousVote[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateAnonymousVoteRepository extends EntityRepository
{
    /**
     * @param string[] $ids
     *
     * @return DebateAnonymousVote[]
     */
    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'dav');
        $qb->where(predicates: 'dav.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    /**
     * Count anonymous debate contributors (votes) for a project.
     *
     * IMPORTANT: We only count votes, not arguments, because users MUST vote before they can post an argument.
     */
    public function countAnonymousContributorsByProject(Project $project): int
    {
        return (int) $this->createQueryBuilder(alias: 'dav')
            ->select(select: 'COUNT(dav.id)')
            ->innerJoin(join: 'dav.debate', alias: 'd')
            ->innerJoin(join: 'd.step', alias: 's')
            ->innerJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->where(predicates: 'pas.project = :project')
            ->setParameter(key: 'project', value: $project)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'dav')
            ->select(select: 'COUNT(dav.id)')
            ->where(predicates: 'dav.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countDistinctTokensByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'dav')
            ->select(select: 'COUNT(DISTINCT dav.token)')
            ->where(predicates: 'dav.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }
}
