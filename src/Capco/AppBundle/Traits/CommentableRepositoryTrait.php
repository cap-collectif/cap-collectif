<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\UserBundle\Entity\User;

trait CommentableRepositoryTrait
{
    public function countByCommentableIdsComments(
        string $type,
        array $commentableIds,
        ?User $viewer = null
    ): array {
        $qb = $this->getByCommentableIdsQueryBuilder(type: $type, commentableIds: $commentableIds, excludeAnswers: true, viewer: $viewer)
            ->select(select: 'p.id as commentable_id, count(c.id) AS totalCount')
            ->groupBy(groupBy: 'p.id')
        ;
        $qb->andWhere("c.moderationStatus = 'APPROVED'");

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getArrayResult()
        ;
    }

    public function countCommentsAndAnswersByCommentableIds(
        string $type,
        array $ids,
        ?User $viewer
    ): array {
        $qb = $this->getByCommentableIdsQueryBuilder(type: $type, commentableIds: $ids, excludeAnswers: false, viewer: $viewer)
            ->select(select: 'p.id as commentable_id, count(c.id) AS totalCount')
            ->andWhere("c.moderationStatus = 'APPROVED'")
            ->groupBy(groupBy: 'p.id')
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getArrayResult()
        ;
    }

    public function getByCommentableIds(
        string $type,
        array $commentableIds,
        ?int $offset,
        ?int $limit,
        string $field,
        string $direction,
        ?User $viewer
    ): array {
        $qb = $this->getByCommentableIdsQueryBuilder(type: $type, commentableIds: $commentableIds, excludeAnswers: true, viewer: $viewer);
        // Pinned always come first
        $qb->addOrderBy(sort: 'c.pinned', order: 'DESC');

        $qb->andWhere("c.moderationStatus = 'APPROVED'");

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'c.publishedAt', order: $direction);
            if (ProposalComment::class === $type || Proposal::class === $type) {
                $qb->addOrderBy(sort: 'c.createdAt', order: $direction);
            }
        }

        if ('UPDATED_AT' === $field) {
            $qb->addOrderBy(sort: 'c.updatedAt', order: $direction);
        }

        if ('POPULARITY' === $field) {
            $qb->addOrderBy(sort: 'c.votesCount', order: $direction);
        }

        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        $qb = $qb->getQuery();

        return $qb->getResult();
    }
}
