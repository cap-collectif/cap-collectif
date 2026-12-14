<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Page;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class PageRepository extends EntityRepository implements SluggableRepositoryInterface
{
    public function getAll()
    {
        $qb = $this->createQueryBuilder(alias: 'p')->orderBy(sort: 'p.createdAt', order: 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Only published pages are reachable by their slug, whatever the viewer's role, like articles.
     */
    public function getBySlug(string $slug): ?Page
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->leftJoin(join: 'p.translations', alias: 'pt')
            ->andWhere('pt.slug = :slug')
            ->andWhere('p.isEnabled = true')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Pages are ordered by their title in the default locale, like the former Sonata list.
     */
    public function getPaginated(
        string $defaultLocale,
        ?string $search = null,
        ?int $offset = null,
        ?int $limit = null
    ): Paginator {
        $qb = $this->getPaginatedQueryBuilder(search: $search)
            ->leftJoin(join: 'p.translations', alias: 'dt', conditionType: 'WITH', condition: 'dt.locale = :defaultLocale')
            ->setParameter(key: 'defaultLocale', value: $defaultLocale)
            ->orderBy(sort: 'dt.title', order: 'ASC')
            ->addOrderBy(sort: 'p.id', order: 'ASC')
        ;

        if (null !== $offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return new Paginator(query: $qb);
    }

    public function countAll(?string $search = null): int
    {
        $qb = $this->getPaginatedQueryBuilder(search: $search)->select(select: 'COUNT(DISTINCT p.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function getPaginatedQueryBuilder(?string $search = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'p');

        if (null !== $search && '' !== trim(string: $search)) {
            $qb
                ->leftJoin(join: 'p.translations', alias: 'st')
                ->andWhere('st.title LIKE :search')
                ->setParameter(key: 'search', value: '%' . trim(string: $search) . '%')
            ;
        }

        return $qb;
    }
}
