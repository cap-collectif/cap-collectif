<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * CommentVoteRepository.
 */
class CommentVoteRepository extends EntityRepository
{
    public function getAllByComment(
        Comment $comment,
        ?int $offset = 0,
        ?int $limit = 10,
        ?string $field = 'PUBLISHED_AT',
        ?string $direction = 'ASC'
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'cv')
            ->andWhere('cv.comment = :comment')
            ->setParameter(key: 'comment', value: $comment)
        ;
        if ('PUBLISHED_AT' === $field) {
            $qb->orderBy(sort: 'cv.createdAt', order: $direction);
        }

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countAllByComment(Comment $comment): int
    {
        return (int) $this->createQueryBuilder(alias: 'cv')
            ->select(select: 'COUNT(cv.id)')
            ->where(predicates: 'cv.comment = :comment')
            ->setParameter(key: 'comment', value: $comment)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countAllByVoter(User $voter): int
    {
        $qb = $this->prepareVoterQuery(voter: $voter);

        return (int) $qb
            ->select(select: 'COUNT(cv.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function findAllByVoter(User $voter, int $offset = 0, int $limit = 100): array
    {
        $qb = $this->prepareVoterQuery(voter: $voter);

        return $qb
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function prepareVoterQuery(User $voter): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'cv');

        return $qb
            ->leftJoin(join: 'cv.comment', alias: 'c')
            ->where(predicates: $qb->expr()->eq(x: 'cv.user', y: ':voter'))
            ->andWhere('c.published = true')
            ->setParameter(key: ':voter', value: $voter)
        ;
    }

    /**
     * @return iterable<CommentVote>
     */
    public function findByProposal(Proposal $proposal): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->join(join: 'CapcoAppBundle:ProposalComment', alias: 'c', conditionType: 'WITH', condition: 'v.comment = c')
            ->join(join: 'CapcoAppBundle:Proposal', alias: 'p', conditionType: 'WITH', condition: 'c.proposal = p')
            ->where(predicates: 'p = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        return $qb->getQuery()->toIterable();
    }
}
