<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\MenuItem;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * MenuItemRepository.
 */
class MenuItemRepository extends EntityRepository
{
    public function findOneByLink(string $link): ?MenuItem
    {
        $qb = $this->createQueryBuilder(alias: 'mi')
            ->leftJoin(join: 'mi.translations', alias: 'mit')
            ->where(predicates: 'mit.link = :link')
            ->setParameter(key: 'link', value: $link)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getPublishedFooterPages(): array
    {
        $qb = $this->createQueryBuilder(alias: 'i')
            ->addSelect(select: 'page')
            ->andWhere('i.parent IS NULL')
            ->andWhere('i.menu = :menu')
            ->setParameter(key: 'menu', value: MenuItem::TYPE_FOOTER)
            ->addOrderBy(sort: 'i.position', order: 'ASC')
        ;
        $qb = $this->whereIsEnabled(qb: $qb);

        return $qb->getQuery()->getResult();
    }

    public function getParentItems($menu)
    {
        $qb = $this->createQueryBuilder(alias: 'i')
            ->addSelect(select: 'page')
            ->andWhere('i.parent IS NULL')
            ->andWhere('i.menu = :menu')
            ->setParameter(key: 'menu', value: $menu)
            ->addOrderBy(sort: 'i.position', order: 'ASC')
        ;

        $qb = $this->whereIsEnabled(qb: $qb);

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getResult()
        ;
    }

    public function getChildItems($menu)
    {
        $qb = $this->createQueryBuilder(alias: 'i')
            ->addSelect('parent', 'page')
            ->leftJoin(join: 'i.parent', alias: 'parent')
            ->andWhere('i.parent IS NOT NULL')
            ->andWhere('i.menu = :menu')
            ->setParameter(key: 'menu', value: $menu)
            ->addOrderBy(sort: 'i.position', order: 'ASC')
        ;

        $qb = $this->whereIsEnabled(qb: $qb);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<MenuItem>
     */
    public function getChildrenByItem(MenuItem $menuItem): array
    {
        $qb = $this->createQueryBuilder(alias: 'i')
            ->where(predicates: 'i.parent = :menuItem')
            ->andWhere('i.menu = 1')
            ->setParameter(key: 'menuItem', value: $menuItem)
            ->addOrderBy(sort: 'i.position', order: 'ASC')
        ;

        $qb = $this->whereIsEnabled(qb: $qb);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<MenuItem>
     */
    public function findMainEnabledNavBarItems(): array
    {
        $qb = $this->createQueryBuilder(alias: 'i')
            ->where(predicates: 'i.menu = 1')
            ->andWhere('i.parent IS NULL')
        ;

        $qb = $this->whereIsEnabled(qb: $qb);

        $qb->orderBy(sort: 'i.parent');
        $qb->addOrderBy(sort: 'i.position');

        return $qb->getQuery()->getResult();
    }

    /**
     * @param array<int> $ids the menu items allowed by the enabled features
     */
    public function getAdminPaginated(array $ids, ?string $search = null, ?int $offset = null, ?int $limit = null): Paginator
    {
        // Each root item is followed by its sub items
        $qb = $this->getAdminQueryBuilder(ids: $ids, search: $search)
            ->leftJoin(join: 'mi.parent', alias: 'parent')
            ->addSelect(select: 'COALESCE(parent.position, mi.position) AS HIDDEN rootPosition')
            ->addSelect(select: 'COALESCE(parent.id, mi.id) AS HIDDEN rootId')
            ->addSelect(select: 'CASE WHEN parent.id IS NULL THEN 0 ELSE 1 END AS HIDDEN isChild')
            ->orderBy(sort: 'mi.menu', order: 'ASC')
            ->addOrderBy(sort: 'rootPosition', order: 'ASC')
            ->addOrderBy(sort: 'rootId', order: 'ASC')
            ->addOrderBy(sort: 'isChild', order: 'ASC')
            ->addOrderBy(sort: 'mi.position', order: 'ASC')
            ->addOrderBy(sort: 'mi.id', order: 'ASC')
        ;

        if (null !== $offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return new Paginator(query: $qb);
    }

    /**
     * @param array<int> $ids the menu items allowed by the enabled features
     */
    public function countAdmin(array $ids, ?string $search = null): int
    {
        return (int) $this->getAdminQueryBuilder(ids: $ids, search: $search)
            ->select(select: 'COUNT(DISTINCT mi.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Header root items without link, the only ones that can hold sub menus.
     *
     * @return array<MenuItem>
     */
    public function getParentCandidates(): array
    {
        return $this->createQueryBuilder(alias: 'mi')
            ->leftJoin(join: 'mi.translations', alias: 'mit')
            ->where(predicates: 'mi.parent IS NULL')
            ->andWhere('mi.menu = :header')
            ->andWhere('mit.link IS NULL OR mit.link = :blankLink')
            ->setParameter(key: 'header', value: MenuItem::TYPE_HEADER)
            ->setParameter(key: 'blankLink', value: '')
            ->orderBy(sort: 'mi.position', order: 'ASC')
            ->addOrderBy(sort: 'mi.id', order: 'ASC')
            ->distinct()
            ->getQuery()
            ->getResult()
        ;
    }

    public function hasChildren(MenuItem $menuItem): bool
    {
        if (null === $menuItem->getId()) {
            return false;
        }

        return (int) $this->createQueryBuilder(alias: 'mi')
            ->select(select: 'COUNT(mi.id)')
            ->where(predicates: 'mi.parent = :menuItem')
            ->setParameter(key: 'menuItem', value: $menuItem)
            ->getQuery()
            ->getSingleScalarResult() > 0
        ;
    }

    /**
     * @param array<int> $ids
     */
    private function getAdminQueryBuilder(array $ids, ?string $search = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'mi')
            ->leftJoin(join: 'mi.translations', alias: 'mit')
            ->andWhere('mi.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        if (null !== $search && '' !== trim(string: $search)) {
            $qb
                ->andWhere('mit.title LIKE :search')
                ->setParameter(key: 'search', value: '%' . trim(string: $search) . '%')
            ;
        }

        return $qb;
    }

    private function whereIsEnabled(QueryBuilder $qb): QueryBuilder
    {
        $qb->leftJoin(join: 'i.Page', alias: 'page')
            ->andWhere(
                'i.isEnabled = :isEnabled AND (page.id IS NULL OR (page.id IS NOT NULL AND page.isEnabled = :isEnabled))'
            )
            ->setParameter(key: 'isEnabled', value: true)
        ;

        return $qb;
    }
}
