<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Traits\CommentableRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class PostCommentRepository extends EntityRepository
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

    public function countCommentsByCommentable(
        CommentableInterface $commentable,
        ?User $viewer
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: true, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countCommentsAndAnswersByCommentable(
        CommentableInterface $commentable,
        ?User $viewer
    ): int {
        $qb = $this->getByCommentableQueryBuilder(commentable: $commentable, excludeAnswers: false, viewer: $viewer)->select(
            select: 'count(c.id)'
        );

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getViewerPendingModerationComments(
        Post $post,
        User $user,
        ?int $offset = null,
        ?int $limit = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.post = :post')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: [
                'post' => $post,
                'user' => $user,
            ])
        ;

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return $qb->getQuery()->getResult();
    }

    public function countViewerPendingModerationComments(Post $post, User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'COUNT(c.id)')
            ->where(predicates: "c.moderationStatus = 'PENDING'")
            ->andWhere('c.post = :post')
            ->andWhere('c.author = :user')
            ->setParameters(parameters: ['post' => $post, 'user' => $user])
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return iterable<PostComment>
     */
    public function findByPost(Post $post): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'pc')
            ->join(join: 'pc.post', alias: 'p')
            ->where(predicates: 'p = :post')
            ->setParameter(key: 'post', value: $post)
        ;

        $postComments = $qb->getQuery()->getResult();

        foreach ($postComments as $postComment) {
            yield $postComment;
        }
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
        if ($excludeAnswers && Post::class === $type) {
            $qb->andWhere('c.parent is NULL');
        }
        if (Post::class === $type) {
            $qb->leftJoin(join: 'c.post', alias: 'p');
        }

        if (PostComment::class === $type) {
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
        if ($excludeAnswers && $commentable instanceof Post) {
            $qb->andWhere('c.parent is NULL');
        }
        if ($commentable instanceof Post) {
            $qb->andWhere('c.post = :post')->setParameter(key: 'post', value: $commentable);
        }

        if ($commentable instanceof PostComment) {
            $qb->andWhere('c.parent = :comment')->setParameter(key: 'comment', value: $commentable);
        }

        return $qb;
    }
}
