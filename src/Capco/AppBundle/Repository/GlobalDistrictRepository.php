<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Event;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class GlobalDistrictRepository extends EntityRepository implements SluggableRepositoryInterface
{
    public function findByIds(array $ids): array
    {
        $query = $this->createQueryBuilder(alias: 'd');
        $query
            ->andWhere('d.id IN (:ids)')
            ->leftJoin(join: 'd.translations', alias: 'dt')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $query->getQuery()->getResult();
    }

    public function getWithPagination(int $offset, int $limit, ?string $name = null): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'd');
        $qb->leftJoin(join: 'd.translations', alias: 'dt');
        if (null !== $name) {
            $qb->andWhere('dt.name LIKE :name')->setParameter(key: 'name', value: '%' . $name . '%');
        }
        $qb->orderBy(sort: 'dt.name', order: 'ASC');
        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countAll(?string $name = null): int
    {
        $qb = $this->createQueryBuilder(alias: 'd');
        $qb->select(select: 'count(d.id)');
        if (null !== $name) {
            $qb->leftJoin(join: 'd.translations', alias: 'dt');
            $qb->andWhere('dt.name LIKE :name')->setParameter(key: 'name', value: '%' . $name . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getBySlug(string $slug): ?GlobalDistrict
    {
        $qb = $this->createQueryBuilder(alias: 'pd')
            ->leftJoin(join: 'pd.translations', alias: 'pdt')
            ->andWhere('pdt.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    // TODO remove me when project page is in React
    public function findAllOrderedByPosition(string $projectId): array
    {
        // Get all districts already associated with the project first
        $in = $this->createQueryBuilder(alias: 'd')
            ->innerJoin(join: 'd.projectDistrictPositioners', alias: 'positioner')
            ->where(predicates: 'positioner.project = :projectId')
            ->leftJoin(join: 'd.translations', alias: 'dt')
            ->setParameter(key: 'projectId', value: $projectId)
            ->orderBy(sort: 'positioner.position')
            ->getQuery()
            ->getResult()
        ;
        // Get districts not linked to the project (There are projects already appearing in $in)
        $out = $this->createQueryBuilder(alias: 'd')
            ->leftJoin(join: 'd.projectDistrictPositioners', alias: 'positioner')
            ->where(predicates: 'positioner.project != :projectId OR positioner IS NULL')
            ->leftJoin(join: 'd.translations', alias: 'dt')
            ->setParameter(key: 'projectId', value: $projectId)
            ->getQuery()
            ->getResult()
        ;
        foreach (array_diff($out, $in) as $item) {
            $in[] = $item;
        }

        return $in;
    }

    public function findByEvent(Event $event, ?int $offset = null, ?int $limit = null): array
    {
        $qb = $this->findByEventQueryBuilder(event: $event);

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByEvent(Event $event): int
    {
        $qb = $this->findByEventQueryBuilder(event: $event);
        $qb->select(select: 'COUNT(d.id)');

        return $qb->getQuery()->getSingleScalarResult() ?? 0;
    }

    public function findOneByTitle(string $title): ?GlobalDistrict
    {
        $qb = $this->createQueryBuilder(alias: 'd')
            ->innerJoin(join: 'd.translations', alias: 'dt')
            ->where(predicates: 'dt.name LIKE :title')
            ->setParameter(key: 'title', value: '%' . $title . '%')
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    private function findByEventQueryBuilder(Event $event): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'd')
            ->join(join: 'd.eventDistrictPositioners', alias: 'ep')
            ->where(predicates: 'ep.event = :event')
            ->setParameter(key: 'event', value: $event)
        ;
    }
}
