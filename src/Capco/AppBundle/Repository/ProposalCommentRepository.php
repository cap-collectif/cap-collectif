<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Traits\CommentableRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ProposalCommentRepository extends EntityRepository
{
    use CommentableRepositoryTrait;

    public function getByCommentable(
        CommentableInterface $commentable,
        ?int $offset,
        ?int $limit,
        string $field,
        string $direction,
        ?User $viewer
    ): Paginator {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: true, viewer: $viewer);
        // Pinned always come first
        $qb->addOrderBy(sort: 'c.pinned', order: 'DESC');

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'c.publishedAt', order: $direction);
            $qb->addOrderBy(sort: 'c.createdAt', order: $direction);
        }

        if ('UPDATED_AT' === $field) {
            $qb->addOrderBy(sort: 'c.updatedAt', order: $direction);
        }

        if ('POPULARITY' === $field) {
            $qb->addOrderBy(sort: 'c.votesCount', order: $direction);
        }

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countCommentsByCommentable(
        CommentableInterface $commentable,
        ?User $viewer = null
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: true, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return (int) $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countCommentsAndAnswersByCommentable(
        CommentableInterface $commentable,
        ?User $viewer
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: false, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return (int) $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function getByProject(
        Project $project,
        int $first,
        int $offset,
        bool $onlyTrashed,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->getQueryCommentWithProject(onlyTrashed: $onlyTrashed)
            ->andWhere('pas.project = :project')
            ->setParameter('project', $project)
            ->setFirstResult($first)
            ->setMaxResults($offset)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy('c.publishedAt', $direction);
            $qb->addOrderBy('c.createdAt', $direction);
        }

        if ('UPDATED_AT' === $field) {
        }

        if ('POPULARITY' === $field) {
            $qb->addOrderBy('c.votesCount', $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countByProject(Project $project, bool $onlyTrashed = false): int
    {
        $query = $this->getQueryCommentWithProject(onlyTrashed: $onlyTrashed)
            ->select('COUNT(c.id)')
            ->andWhere('pas.project = :project')
            ->setParameter('project', $project)
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function getCommentsByProject(Project $project): array
    {
        $qb = $this->getQueryCommentWithProject();
        $qb->andWhere(
            $qb
                ->expr()
                ->andX(
                    $qb->expr()->eq('pas.project', ':project'),
                    $qb->expr()->isInstanceOf('c', ':proposalComment')
                )
        );
        $qb->setParameters([
            ':project' => $project,
            ':proposalComment' => $this->_em->getClassMetadata(className: ProposalComment::class),
        ]);

        return $qb->getQuery()->getResult();
    }

    public function getViewerPendingModerationComments(
        Proposal $proposal,
        User $user,
        ?int $offset = null,
        ?int $limit = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.proposal = :proposal')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: [
                'proposal' => $proposal,
                'user' => $user,
            ])
        ;

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return $qb->getQuery()->getResult();
    }

    public function countViewerPendingModerationComments(Proposal $proposal, User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'COUNT(c.id)')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.proposal = :proposal')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: ['proposal' => $proposal, 'user' => $user])
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return iterable<ProposalComment>
     */
    public function findByProposal(Proposal $proposal): iterable
    {
        $qb = $this->getByCommentableQueryBuilder(commentable: $proposal, excludeAnswers: false, viewer: null);

        return $qb->getQuery()->toIterable();
    }

    protected function getPublishedNotTrashedQueryBuilder(?User $viewer): QueryBuilder
    {
        return $this->getPublishedQueryBuilder(viewer: $viewer)->andWhere('c.trashedStatus IS NULL');
    }

    protected function getPublishedQueryBuilder(?User $viewer): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'c')->orWhere('c.published = true');
        if ($viewer) {
            $qb->orWhere('c.author = :viewer AND c.published = false')->setParameter(
                key: 'viewer',
                value: $viewer
            );
        }

        return $qb;
    }

    protected function getQueryCommentWithProject(bool $onlyTrashed = false)
    {
        $query = $this->createQueryBuilder(alias: 'c')
            ->leftJoin(join: 'c.proposal', alias: 'p')
            ->leftJoin(join: 'p.proposalForm', alias: 'f')
            ->leftJoin(join: 'f.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
        ;

        if ($onlyTrashed) {
            $query = $query->andWhere('c.trashedAt IS NOT NULL')->orderBy(sort: 'c.trashedAt', order: 'DESC');
        } else {
            $query = $query->andWhere('c.trashedAt IS NULL')->orderBy(sort: 'c.publishedAt', order: 'DESC');
        }

        return $query;
    }

    private function getByCommentableIdsQueryBuilder(
        string $type,
        array $commentableIds,
        bool $excludeAnswers = true,
        ?User $viewer = null
    ): QueryBuilder {
        $qb = $this->getPublishedNotTrashedQueryBuilder(viewer: $viewer);
        if ($excludeAnswers && Proposal::class === $type) {
            $qb->andWhere('c.parent is NULL');
        }
        if (Proposal::class === $type) {
            $qb->leftJoin(join: 'c.proposal', alias: 'p');
        }

        if (ProposalComment::class === $type) {
            $qb->leftJoin(join: 'c.parent', alias: 'p');
        }
        $qb->andWhere('p.id IN(:ids)')->setParameter(key: 'ids', value: $commentableIds);

        return $qb;
    }

    private function getByCommentableQueryBuilder(
        CommentableInterface $commentable,
        bool $excludeAnswers = true,
        ?User $viewer = null
    ): QueryBuilder {
        $qb = $this->getPublishedNotTrashedQueryBuilder(viewer: $viewer);
        if ($excludeAnswers && $commentable instanceof Proposal) {
            $qb->andWhere('c.parent is NULL');
        }
        if ($commentable instanceof Proposal) {
            $qb->andWhere('c.proposal = :proposal')->setParameter(key: 'proposal', value: $commentable);
        }

        if ($commentable instanceof ProposalComment) {
            $qb->andWhere('c.parent = :comment')->setParameter(key: 'comment', value: $commentable);
        }

        return $qb;
    }
}
