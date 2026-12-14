<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Traits\CommentableRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class EventCommentRepository extends EntityRepository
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

    public function countCommentsAndAnswersByCommentable(
        CommentableInterface $commentable,
        ?User $viewer
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: false, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countCommentsByCommentable(
        CommentableInterface $commentable,
        ?User $viewer
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: true, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getViewerPendingModerationComments(
        Event $event,
        User $user,
        ?int $offset = null,
        ?int $limit = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.Event = :event')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: [
                'event' => $event,
                'user' => $user,
            ])
        ;

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return $qb->getQuery()->getResult();
    }

    public function countViewerPendingModerationComments(Event $event, User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'COUNT(c.id)')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.Event = :event')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: ['event' => $event, 'user' => $user])
        ;

        return $qb->getQuery()->getSingleScalarResult();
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

    private function getByCommentableIdsQueryBuilder(
        string $type,
        array $commentableIds,
        bool $excludeAnswers = true,
        ?User $viewer = null
    ): QueryBuilder {
        $qb = $this->getPublishedNotTrashedQueryBuilder(viewer: $viewer);
        if ($excludeAnswers && Event::class === $type) {
            $qb->andWhere('c.parent is NULL');
        }
        if (Event::class === $type) {
            $qb->leftJoin(join: 'c.Event', alias: 'p');
        }

        if (EventComment::class === $type) {
            $qb->leftJoin(join: 'c.parent', alias: 'p');
        }
        $qb->andWhere('p.id IN (:ids)')->setParameter(key: 'ids', value: $commentableIds);

        return $qb;
    }

    private function getByCommentableQueryBuilder(
        CommentableInterface $commentable,
        bool $excludeAnswers,
        ?User $viewer
    ): QueryBuilder {
        $qb = $this->getPublishedNotTrashedQueryBuilder(viewer: $viewer);
        if ($excludeAnswers && $commentable instanceof Event) {
            $qb->andWhere('c.parent is NULL');
        }
        if ($commentable instanceof Event) {
            $qb->andWhere('c.Event = :event')->setParameter(key: 'event', value: $commentable);
        }

        if ($commentable instanceof EventComment) {
            $qb->andWhere('c.parent = :comment')->setParameter(key: 'comment', value: $commentable);
        }

        return $qb;
    }
}
