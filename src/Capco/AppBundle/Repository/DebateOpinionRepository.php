<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|DebateOpinion find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateOpinion findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateOpinion[] findAll()
 *
 * @phpstan-method DebateOpinion[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateOpinionRepository extends EntityRepository
{
    public function getByDebate(Debate $debate, int $limit, int $offset): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->andWhere('o.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;

        $qb->setFirstResult(firstResult: $offset);
        $qb->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countByDebate(Debate $debate): int
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->select(select: 'COUNT(o)')
            ->andWhere('o.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
