<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|DebateVote find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateVote findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateVote[] findAll()
 *
 * @phpstan-method DebateVote[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateAnonymousArgumentVoteRepository extends EntityRepository
{
    public function getOneByDebateArgumentAndUser(
        DebateAnonymousArgument $debateArgument,
        User $user
    ): ?DebateAnonymousArgumentVote {
        return $this->getByDebateArgumentQueryBuilder(debateArgument: $debateArgument, onlyPublished: false)
            ->andWhere('v.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * @param array<string, mixed> $orderBy
     */
    public function getByDebateArgument(
        DebateAnonymousArgument $debateArgument,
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

    public function countByDebateArgument(DebateAnonymousArgument $debateArgument): int
    {
        return (int) $this->getByDebateArgumentQueryBuilder(debateArgument: $debateArgument)
            ->select(select: 'COUNT(v)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'daav')
            ->select(select: 'COUNT(daav.id)')
            ->innerJoin(join: 'daav.debateAnonymousArgument', alias: 'daa')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daav.published = true')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    private function getByDebateArgumentQueryBuilder(
        DebateAnonymousArgument $debateArgument,
        bool $onlyPublished = true
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->andWhere('v.debateAnonymousArgument = :debateArgument')
            ->setParameter(key: 'debateArgument', value: $debateArgument)
        ;

        if ($onlyPublished) {
            $qb->andWhere('v.published = true');
        }

        return $qb;
    }
}
