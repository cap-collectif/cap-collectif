<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class MediaResponseRepository extends EntityRepository
{
    /** @return list<MediaResponse> */
    public function findByMedia(Media $media): array
    {
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        try {
            // Load incomplete replies before restoring the filter so attachment ownership can be checked.
            return $this->createQueryBuilder(alias: 'r')
                ->addSelect(select: 'reply')->leftJoin(join: 'r.reply', alias: 'reply')
                ->innerJoin(join: 'r.medias', alias: 'm')
                ->where(predicates: 'm = :media')->setParameter(key: 'media', value: $media)
                ->getQuery()->getResult()
            ;
        } finally {
            if ($wasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
        }
    }

    public function countParticipantsByQuestion(
        MediaQuestion $question,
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

    public function countByQuestion(
        MediaQuestion $question,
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

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getAllByQuestion(
        AbstractQuestion $question,
        $limit = 32,
        $offset = 0,
        bool $withNotConfirmedUser = false
    ): Paginator {
        /** @var QueryBuilder $qb */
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

    private function getNoEmptyResultQueryBuilder(): QueryBuilder
    {
        return // Some fixes until we use a proper JSON query
            // TODO: This only works for question on a reply
            // We must support responses on a proposal/other object
            $this->createQueryBuilder(alias: 'r')
                ->leftJoin(join: 'r.reply', alias: 'reply')
                ->andWhere('(reply.draft = false')
                ->leftJoin(join: 'r.medias', alias: 'media')
                ->andWhere('media.id IS NOT NULL)')
        ;
    }
}
