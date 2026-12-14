<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ValueResponseRepository extends EntityRepository
{
    /**
     * @param list<string> $ids
     *
     * @return list<ValueResponse>
     */
    public function findByIdsWithReply(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        try {
            // Initialize incomplete replies before restoring the filter so ownership can be checked.
            return $this->createQueryBuilder(alias: 'r')
                ->addSelect(select: 'reply')->leftJoin(join: 'r.reply', alias: 'reply')
                ->where(predicates: 'r.id IN (:ids)')->setParameter(key: 'ids', value: $ids)
                ->getQuery()->getResult()
            ;
        } finally {
            if ($wasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
        }
    }

    public function countByQuestion(
        AbstractQuestion $question,
        bool $withNotConfirmedUser = false
    ): int {
        $qb = $this->getNoEmptyResultQueryBuilder()
            ->select(select: 'COUNT(r.id)')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'reply.author', alias: 'author')
            ->andWhere('question.id = :question')
        ;
        if (!$withNotConfirmedUser) {
            $qb->andWhere(
                'author.newEmailConfirmationToken IS NULL AND author.confirmationToken IS NULL'
            );
        }
        $qb->setParameter(key: 'question', value: $question);

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countParticipantsByQuestion(
        AbstractQuestion $question,
        bool $withNotConfirmedUser = false
    ): int {
        $qb = $this->getNoEmptyResultQueryBuilder()
            ->select(select: 'COUNT(DISTINCT reply.author)')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'reply.author', alias: 'author')
            ->andWhere('question.id = :question')
        ;

        if (!$withNotConfirmedUser) {
            $qb->andWhere(
                'author.newEmailConfirmationToken IS NULL AND author.confirmationToken IS NULL'
            );
        }
        $qb->setParameter(key: 'question', value: $question);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getAllByQuestion(
        AbstractQuestion $question,
        $limit = 32,
        $offset = 0,
        bool $withNotConfirmedUser = false
    ): Paginator {
        $qb = $this->getNoEmptyResultQueryBuilder()
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'reply.author', alias: 'author')
            ->andWhere('question.id = :question')
        ;
        if (!$withNotConfirmedUser) {
            $qb->andWhere(
                'author.newEmailConfirmationToken IS NULL AND author.confirmationToken IS NULL'
            );
        }
        $qb->setParameter(key: 'question', value: $question);

        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->useQueryCache(bool: true)
        ;

        return new Paginator(query: $query);
    }

    public function getAllByQuestionWithoutPaginator(
        AbstractQuestion $question,
        bool $withNotConfirmedUser = false
    ) {
        $qb = $this->getNoEmptyResultQueryBuilder()
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'reply.author', alias: 'author')
            ->andWhere('question.id = :question')
        ;
        if (!$withNotConfirmedUser) {
            $qb->andWhere(
                'author.newEmailConfirmationToken IS NULL AND author.confirmationToken IS NULL'
            );
        }
        $qb->setParameter(key: 'question', value: $question);

        $query = $qb->getQuery()->useQueryCache(bool: true);

        return $query->getResult();
    }

    public function countByValue(int $questionId)
    {
        $qb = $this->getNoEmptyResultQueryBuilder();

        return $qb
            ->select(select: 'r.value as choice, COUNT(r.value) AS count')
            ->andWhere('r.question = :id')
            ->setParameter(key: 'id', value: $questionId)
            ->groupBy(groupBy: 'r.value')
            ->orderBy(sort: 'r.value', order: 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function countCategories(?AbstractQuestion $question = null, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->select(select: 'r.iaCategory as value')
            ->addSelect(select: 'count(r.id) as counter')
            ->andWhere('r.iaCategory IS NOT NULL')
            ->groupBy(groupBy: 'r.iaCategory')
            ->orderBy(sort: 'counter', order: 'DESC')
            ->setMaxResults(maxResults: $limit)
        ;

        if ($question) {
            $qb->andWhere('r.question = :question')->setParameter(key: 'question', value: $question);
        }

        return $qb->getQuery()->getArrayResult();
    }

    private function getNoEmptyResultQueryBuilder(): QueryBuilder
    {
        return // Some fixes until we use a proper JSON query
            // TODO: This only works for question on a reply
            // We must support responses on a proposal/other object
            $this->createQueryBuilder(alias: 'r')
                ->leftJoin(join: 'r.reply', alias: 'reply')
                ->andWhere('(reply.draft = false')
                ->andWhere('r.value IS NOT NULL')
                ->andWhere('r.value NOT LIKE :emptyValueOne')
                ->andWhere('r.value NOT LIKE :emptyValueTwo')
                ->andWhere('r.value NOT LIKE :emptyValueTree)')
                ->setParameter(key: 'emptyValueOne', value: '{"labels":[],"other":null}')
                ->setParameter(key: 'emptyValueTwo', value: '{"labels":[null],"other":null}')
                ->setParameter(key: 'emptyValueTree', value: 'null')
        ;
    }
}
