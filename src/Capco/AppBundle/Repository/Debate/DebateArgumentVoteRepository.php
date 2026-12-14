<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|DebateVote find($id, $lockMode = null, $lockVersion = null)
 * @method null|DebateVote findOneBy(array $criteria, array $orderBy = null)
 * @method DebateVote[]    findAll()
 * @method DebateVote[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DebateArgumentVoteRepository extends EntityRepository
{
    public function getOneByDebateArgumentAndUser(
        DebateArgument $debateArgument,
        User $user
    ): ?DebateArgumentVote {
        return $this->getByDebateArgumentQueryBuilder(debateArgument: $debateArgument, onlyPublished: false)
            ->andWhere('v.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getByDebateArgument(
        DebateArgument $debateArgument,
        int $limit,
        int $offset,
        array $orderBy
    ): Paginator {
        $qb = $this->getByDebateArgumentQueryBuilder(debateArgument: $debateArgument)
            ->addOrderBy(sort: 'v.' . $orderBy['field'], order: $orderBy['direction'])
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function countByDebateArgument(DebateArgument $debateArgument): int
    {
        return (int) $this->getByDebateArgumentQueryBuilder(debateArgument: $debateArgument)
            ->select(select: 'COUNT(v)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'dav')
            ->select(select: 'COUNT(dav.id)')
            ->innerJoin(join: 'dav.debateArgument', alias: 'da')
            ->where(predicates: 'da.debate = :debate')
            ->andWhere('dav.published = true')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    private function getByDebateArgumentQueryBuilder(
        DebateArgument $debateArgument,
        bool $onlyPublished = true
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->andWhere('v.debateArgument = :debateArgument')
            ->setParameter(key: 'debateArgument', value: $debateArgument)
        ;

        if ($onlyPublished) {
            $qb->andWhere('v.published = true');
        }

        return $qb;
    }
}
