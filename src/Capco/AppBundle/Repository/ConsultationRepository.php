<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * ConsultationRepository. *.
 *
 * @method null|Consultation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Consultation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Consultation[] findAll()
 *
 * @phpstan-method Consultation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ConsultationRepository extends EntityRepository
{
    public static function createSlugCriteria(string $slug): Criteria
    {
        return Criteria::create()->andWhere(expression: Criteria::expr()->eq(field: 'slug', value: $slug));
    }

    public function findOneBySlugs(
        string $stepSlug,
        string $projectSlug,
        ?string $consultationSlug = null
    ): ?Consultation {
        $qb = $this->createQueryBuilder(alias: 'c');

        return $qb
            ->leftJoin(join: 'c.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere($qb->expr()->eq(x: 'c.slug', y: ':consultationSlug'))
            ->andWhere($qb->expr()->eq(x: 'p.slug', y: ':projectSlug'))
            ->andWhere($qb->expr()->eq(x: 's.slug', y: ':stepSlug'))
            ->setParameters(parameters: compact('stepSlug', 'projectSlug', 'consultationSlug'))
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getByConsultationStepPaginated(
        ConsultationStep $cs,
        int $offset = 0,
        int $limit = 100
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'c');

        $query = $qb
            ->andWhere($qb->expr()->eq(x: 'c.step', y: ':cs'))
            ->addOrderBy(sort: 'c.position')
            ->setParameter(key: 'cs', value: $cs)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->orderBy(sort: 'c.createdAt', order: 'ASC')
        ;

        return new Paginator(query: $query);
    }

    public function countByStep(ConsultationStep $cs): int
    {
        $qb = $this->createQueryBuilder(alias: 'c');

        return $qb
            ->select(select: 'count(DISTINCT c)')
            ->andWhere($qb->expr()->eq(x: 'c.step', y: ':cs'))
            ->setParameter(key: 'cs', value: $cs)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function searchByTerm(string $term): array
    {
        $qb = $this->createQueryBuilder(alias: 'c');
        $qb->andWhere(
            $qb
                ->expr()
                ->andX(
                    $qb->expr()->like(x: 'c.title', y: $qb->expr()->literal(literal: '%' . $term . '%')),
                    $qb->expr()->isNull(x: 'c.step')
                )
        );

        return $qb->getQuery()->getResult();
    }

    public function findPaginated(
        string $orderByField = 'created_at',
        string $orderByDirection = 'ASC',
        int $offset = 0,
        int $limit = 100,
        ?string $query = null
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'c');

        if ($query) {
            $qb->andWhere('c.title LIKE :query')
                ->setParameter(key: 'query', value: "%{$query}%")
            ;
        }

        $query = $qb
            ->addOrderBy(sort: 'c.position')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->orderBy(sort: "c.{$orderByField}", order: $orderByDirection)
        ;

        return new Paginator(query: $query);
    }

    public function getByOwner(Owner $owner, int $offset, int $limit, array $options): array
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOwner(Owner $owner, array $options): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function getByOwnerQueryBuilder(Owner $owner, array $options): QueryBuilder
    {
        $ownerField = $owner instanceof User ? 'p.owner' : 'p.organizationOwner';

        $qb = $this->createQueryBuilder(alias: 'p')
            ->where(predicates: "{$ownerField} = :owner")
            ->setParameter(key: 'owner', value: $owner)
        ;

        if ($query = $options['query']) {
            $qb->andWhere('p.title LIKE :query');
            $qb->setParameter(key: 'query', value: "%{$query}%");
        }

        return $qb;
    }
}
