<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\EventOrderField;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class EventRepository extends EntityRepository
{
    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'e');
        $qb->addSelect('a', 'm', 't')
            ->leftJoin(join: 'e.author', alias: 'a')
            ->leftJoin(join: 'a.media', alias: 'm')
            ->leftJoin(join: 'e.themes', alias: 't')
            ->where(predicates: 'e.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @param array<string, bool> $options
     *
     * @return array<mixed>
     */
    public function getByStep(AbstractStep $step, array $options): array
    {
        $qb = $this->createQueryBuilder(alias: 'e');
        $qb->join(join: 'e.steps', alias: 's')
            ->where(predicates: 's = :step')
            ->setParameter(key: 'step', value: $step)
        ;
        $this->applyEventStatus(qb: $qb, options: $options);

        return $qb->getQuery()->getResult();
    }

    /**
     * Used to index counter in ES.
     */
    public function countAllByUser(User $user): int
    {
        $qb = $this->createAvailableOrApprovedEventsQueryBuilder(alias: 'e');
        $qb->select(select: 'count(DISTINCT e)')
            ->andWhere('e.author = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Maybe use elasticsearch instead of MySQL.
     * If we don't need this to index data.
     */
    public function findAllByUser(
        User $user,
        ?string $field = null,
        ?string $direction = null
    ): array {
        $qb = $this->createAvailableOrApprovedEventsQueryBuilder(alias: 'e')
            ->andWhere('e.author = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        if ($field && $direction && 'START_AT' === $field) {
            $qb->addOrderBy(sort: 'e.startAt', order: $direction);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Get one event by slug.
     */
    public function getOneBySlug(string $slug): ?Event
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->addSelect('a', 't', 'media', 'registration', 'c')
            ->leftJoin(join: 'e.author', alias: 'a')
            ->leftJoin(join: 'e.media', alias: 'media')
            ->leftJoin(join: 'e.themes', alias: 't', conditionType: 'WITH', condition: 't.isEnabled = true')
            ->leftJoin(join: 'e.projects', alias: 'c', conditionType: 'WITH', condition: 'c.visibility = :visibility')
            ->leftJoin(join: 'e.registrations', alias: 'registration', conditionType: 'WITH', condition: 'registration.confirmed = true')
            ->leftJoin(join: 'e.translations', alias: 'translation')
            ->andWhere('translation.slug = :slug')
            ->setParameter(key: 'visibility', value: ProjectVisibilityMode::VISIBILITY_PUBLIC)
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Used to index counter in ES.
     */
    public function countByProject(string $projectId): int
    {
        $query = $this->createQueryBuilder(alias: 'e')->select(select: 'COUNT(e.id)');

        return (int) $query
            ->leftJoin(join: 'e.projects', alias: 'p')
            ->where(predicates: 'p.id = :project')
            ->setParameter(key: 'project', value: $projectId)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @deprecated: Remove me when address migration is over.
     */
    public function getEventsWithAddress(mixed $offset = 0, mixed $limit = 1): array
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->addSelect('e.id', 'e.address', 'e.zipCode', 'e.country', 'e.city', 'e.lat', 'e.lng')
            ->orderBy(sort: 'e.createdAt', order: 'ASC')
            ->andWhere('e.addressJson IS NULL')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @deprecated: Remove me when address migration is over.
     */
    public function countAllWithoutJsonAddress(): int
    {
        return $this->createQueryBuilder(alias: 'e')
            ->select(select: 'count(e.id)')
            ->andWhere('e.addressJson IS NULL')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByUserAndReviewStatus(
        ?User $viewer,
        ?User $user,
        array $status,
        $offset = 0,
        $limit = 1
    ) {
        if ($viewer) {
            $user = $viewer;
        }
        $qb = $this->createQueryBuilder(alias: 'e')
            ->addSelect(select: 'r')
            ->orderBy(sort: 'e.createdAt', order: 'ASC')
            ->leftJoin(join: 'e.review', alias: 'r')
            ->andWhere('e.author = :author')
            ->andWhere('r.status IN (:status)')
            ->setParameter(key: 'status', value: $status)
            ->setParameter(key: 'author', value: $user)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countByUserAndReviewStatus(?User $viewer, ?User $user, array $status): int
    {
        if ($viewer) {
            $user = $viewer;
        }
        $qb = $this->createQueryBuilder(alias: 'e')
            ->select(select: 'COUNT(e)')
            ->orderBy(sort: 'e.createdAt', order: 'ASC')
            ->leftJoin(join: 'e.review', alias: 'r')
            ->andWhere('r.status IN (:status)')
            ->setParameter(key: 'status', value: $status)
        ;

        if ($user) {
            $qb->andWhere('e.author = :author')->setParameter(key: 'author', value: $user);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllWithRegistration(?string $eventId = null)
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->leftJoin(join: 'e.translations', alias: 'translation')
            ->leftJoin(join: 'e.review', alias: 'r')
            ->addSelect(select: 'translation.slug, e.id')
            ->andWhere('e.guestListEnabled = true')
            ->andWhere('e.enabled = true OR r.status = :status')
            ->setParameter(key: 'status', value: EventReviewStatusType::APPROVED)
        ;

        if (null !== $eventId) {
            $qb->andWhere('e.id = :eventId')->setParameter(key: 'eventId', value: $eventId);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function getByOwnerPaginated(Owner $owner, int $offset, int $limit, array $options): array
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOwner(Owner $owner, $options): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->select(select: 'count(e.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByOwnerQueryBuilder(Owner $owner, $options): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->leftJoin(join: $owner instanceof User ? 'e.owner' : 'e.organizationOwner', alias: 'o')
            ->andWhere('o.id = :ownerId')
            ->setParameter(key: 'ownerId', value: $owner->getId())
            ->orderBy(sort: 'e.startAt', order: 'DESC')
        ;

        if ($options['query'] ?? false) {
            $qb->join(join: 'e.translations', alias: 'et');
            $qb->andWhere('et.title LIKE :query');
            $qb->setParameter(key: 'query', value: "%{$options['query']}%");
        }

        if ($options['hideUnpublishedEvents'] ?? false) {
            $qb->andWhere('e.enabled = true');
        }
        if ($options['orderBy'] ?? false) {
            $field = match ($options['orderBy']['field']) {
                EventOrderField::START_AT => 'startAt',
                EventOrderField::END_AT => 'endAt',
                default => throw new \RuntimeException(message: "Unknown order: {$options['orderBy']['field']}"),
            };
            $qb->orderBy(sort: 'e.' . $field, order: $options['orderBy']['direction']);
        }

        $this->applyEventStatus(qb: $qb, options: $options);

        switch ($options['status'] ?? false) {
            case EventReviewStatusType::DELETED:
                $qb->andWhere('e.deletedAt IS NOT NULL');

                break;

            case EventReviewStatusType::AWAITING:
            case EventReviewStatusType::APPROVED:
            case EventReviewStatusType::REFUSED:
                $qb->leftJoin(join: 'e.review', alias: 'review');
                $qb->andWhere('e.review IS NOT NULL');

                break;
        }

        return $qb;
    }

    public function countByDistrict(GlobalDistrict $district): int
    {
        $qb = $this->createQueryBuilder(alias: 'e');
        $qb->select(select: 'COUNT(e.id)')
            ->leftJoin(join: 'e.eventDistrictPositioners', alias: 'ed')
            ->andWhere('ed.district = :district')
            ->setParameter(key: 'district', value: $district)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findByDistrict(
        GlobalDistrict $district,
        int $offset,
        int $limit
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'e');
        $qb->leftJoin(join: 'e.eventDistrictPositioners', alias: 'ed')
            ->andWhere('ed.district = :district')
            ->setParameter(key: 'district', value: $district)
        ;

        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $query);
    }

    public function countByTheme(Theme $theme): int
    {
        return (int) $this->createQueryBuilder(alias: 'e')
            ->select(select: 'COUNT(e.id)')
            ->innerJoin(join: 'e.themes', alias: 't')
            ->andWhere('t = :theme')
            ->setParameter(key: 'theme', value: $theme)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @param array{isFuture?: bool} $options
     */
    private function applyEventStatus(QueryBuilder $qb, array $options): void
    {
        if (\array_key_exists(key: 'isFuture', array: $options)) {
            $now = new \DateTime();
            $twentyFourHoursAgo = (new \DateTime())->modify(modifier: '-24 hours');
            if ($options['isFuture']) {
                $qb->andWhere('e.startAt > :now OR (e.startAt < :now AND e.endAt > :now ) OR (e.startAt < :now AND (e.startAt > :twentyFourHoursAgo AND e.endAt IS NULL))')
                    ->setParameter(key: 'now', value: $now)
                    ->setParameter(key: 'twentyFourHoursAgo', value: $twentyFourHoursAgo)
                ;
            } else {
                $qb->andWhere('(e.endAt < :now) OR (e.startAt < :twentyFourHoursAgo AND e.endAt IS NULL)')
                    ->setParameter(key: 'now', value: $now)
                    ->setParameter(key: 'twentyFourHoursAgo', value: $twentyFourHoursAgo)
                ;
            }
        }
    }

    private function createAvailableOrApprovedEventsQueryBuilder(string $alias): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: $alias);
        $qb->leftJoin(join: "{$alias}.review", alias: 'review')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb->expr()->isNull(x: 'review'),
                        $qb->expr()->eq(x: 'review.status', y: ':reviewStatus')
                    )
            )
            ->setParameter(key: 'reviewStatus', value: EventReviewStatusType::APPROVED)
        ;

        return $qb;
    }
}
