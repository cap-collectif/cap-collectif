<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Font;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;

/**
 * @method null|Font find($id, $lockMode = null, $lockVersion = null)
 * @method null|Font findOneBy(array $criteria, array $orderBy = null)
 * @method Font[]    findAll()
 * @method Font[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FontRepository extends EntityRepository
{
    private const DEFAULT_FONT = 'Open Sans';

    /**
     * @return Font[]|iterable
     */
    public function findAllGroupedByName(): iterable
    {
        return $this->createQueryBuilder(alias: 'f')
            ->groupBy(groupBy: 'f.name')
            ->addOrderBy(sort: 'f.isCustom', order: 'ASC')
            ->addOrderBy(sort: 'f.name', order: 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findOneByUploadedFont(array $font): ?Font
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->andWhere($qb->expr()->eq(x: 'f.weight', y: ':weight'))
            ->andWhere($qb->expr()->eq(x: 'f.name', y: ':name'))
            ->andWhere($qb->expr()->eq(x: 'f.style', y: ':style'))
            ->andWhere($qb->expr()->eq(x: 'f.fullname', y: ':fullname'))
            ->setParameters(parameters: [
                'weight' => $font['weight'],
                'name' => $font['name'],
                'style' => $font['style'],
                'fullname' => $font['fullname'],
            ])
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getCurrentHeadingFont(): ?Font
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        $results = $qb
            ->having(having: $qb->expr()->eq(x: 'f.useAsHeading', y: true))
            ->addGroupBy(groupBy: 'f.name')
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getResult()
        ;

        return \count(value: $results) > 0 ? $results[0] : null;
    }

    public function getCurrentBodyFont(): ?Font
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        $results = $qb
            ->having(having: $qb->expr()->eq(x: 'f.useAsBody', y: true))
            ->addGroupBy(groupBy: 'f.name')
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getResult()
        ;

        return \count(value: $results) > 0 ? $results[0] : null;
    }

    /**
     * @return Font[]
     *
     * @throws NonUniqueResultException
     */
    public function getActiveHeadingFonts(): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->where(predicates: $qb->expr()->eq(x: 'f.useAsHeading', y: true))
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Font[]
     *
     * @throws NonUniqueResultException
     */
    public function getActiveBodyFonts(): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->where(predicates: $qb->expr()->eq(x: 'f.useAsBody', y: true))
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Font[]
     */
    public function getCustomActiveFonts(): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->where(
                predicates: 'f.isCustom = 1 AND f.file IS NOT NULL AND (f.useAsBody = 1 OR f.useAsHeading = 1)'
            )
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Font[]
     */
    public function getCustomFonts(): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->where(predicates: 'f.isCustom = 1 AND f.file IS NOT NULL')
            ->getQuery()
            ->getResult()
        ;
    }

    public function getLastUploadedFont(): ?Font
    {
        $baseQuery = $this->createQueryBuilder(alias: 'f')
            ->setMaxResults(maxResults: 1)
            ->addOrderBy(sort: 'f.createdAt', order: 'DESC')
        ;

        $lastFont = (clone $baseQuery)
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        $normalFont = (clone $baseQuery)
            ->where(predicates: 'f.name = :name AND f.weight = :weight AND f.style = :style')
            ->setParameters(parameters: [
                'name' => $lastFont->getName(),
                'style' => 'normal',
                'weight' => 400,
            ])
            ->getQuery()
            ->getResult()
        ;

        if (0 === \count(value: $normalFont)) {
            $result = (clone $baseQuery)
                ->where(predicates: 'f.name = :name AND f.weight <= :weight AND f.style = :style')
                ->setParameters(parameters: [
                    'name' => $lastFont->getName(),
                    'style' => 'normal',
                    'weight' => 900,
                ])
                ->addOrderBy(sort: 'f.weight', order: 'DESC')
                ->getQuery()
                ->getResult()
            ;

            return \count(value: $result) > 0 ? $result[0] : $lastFont;
        }

        return $normalFont[0];
    }

    public function getDefaultFont(): ?Font
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->andWhere($qb->expr()->eq(x: 'f.name', y: ':name'))
            ->setParameter(key: 'name', value: self::DEFAULT_FONT)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * @return Font[]|iterable
     */
    public function getSameFamilyFonts(Font $font): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'f');

        return $qb
            ->andWhere($qb->expr()->eq(x: 'f.name', y: ':name'))
            ->setParameter(key: 'name', value: $font->getName())
            ->getQuery()
            ->getResult()
        ;
    }
}
