<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;

/**
 * OpinionTypeRepository.
 *
 * @method null|OpinionType find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|OpinionType findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method OpinionType[] findAll()
 *
 * @phpstan-method OpinionType[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OpinionTypeRepository extends EntityRepository
{
    public function childrenHierarchy(OpinionType $parent)
    {
        $children = $this->getChildren(parent: $parent);
        foreach ($children as &$child) {
            $child['__children'] = $this->childrenHierarchy(parent: $this->find(id: $child['id']));
        }

        return $children;
    }

    public function getAsArrayById(string $id)
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->where(predicates: 'ot.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getSingleResult(hydrationMode: Query::HYDRATE_ARRAY);
    }

    public function getChildren(OpinionType $parent)
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->andWhere('ot.parent = :parent')
            ->orderBy(sort: 'ot.position', order: 'ASC')
            ->setParameter(key: 'parent', value: $parent)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getOrderedRootNodesQueryBuilder(
        ?Consultation $consultation = null
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->addSelect(
                select: '(COALESCE(p.position, ot.position) * 100 + (
                    CASE
                    WHEN p.position IS NULL THEN 0
                    ELSE ot.position
                END)) AS HIDDEN computed_position'
            )
            ->leftJoin(join: 'ot.parent', alias: 'p', conditionType: 'ot.parent = p.id')
            ->addOrderBy(sort: 'computed_position')
            ->addOrderBy(sort: 'ot.parent')
        ;

        if ($consultation) {
            $qb->andWhere('ot.consultation = :c')->setParameter(key: 'c', value: $consultation);
        } else {
            $qb->andWhere('ot.consultation IS NULL');
        }

        return $qb;
    }

    /**
     * Get all opinionTypes with opinions for user.
     *
     * @return array
     */
    public function getByUser(mixed $user)
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->addSelect('o', 's', 'pas', 'p', 'oc')
            ->leftJoin(join: 'ot.Opinions', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere('s.isEnabled = :enabled')
            ->andWhere('o.published = :enabled')
            ->andWhere('o.author = :author')
            ->setParameter(key: 'enabled', value: true)
            ->setParameter(key: 'author', value: $user)
            ->orderBy(sort: 'ot.position', order: 'ASC')
            ->addOrderBy(sort: 'o.createdAt', order: 'DESC')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * Count all opinionTypes with opinions for user.
     *
     * @return array
     */
    public function countByUser(mixed $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->addSelect('o', 's', 'cas', 'p', 'oc')
            ->join(join: 'ot.Opinions', alias: 'o')
            ->join(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->addGroupBy(groupBy: 'ot.id')
            ->andWhere('o.author = :author')
            ->andWhere('o.published = :enabled')
            ->andWhere('s.isEnabled = :enabled')
            ->setParameter(key: 'enabled', value: true)
            ->setParameter(key: 'author', value: $user)
            ->orderBy(sort: 'ot.position', order: 'ASC')
            ->addOrderBy(sort: 'o.createdAt', order: 'DESC')
        ;

        return (int) $qb->getQuery()->getScalarResult();
    }

    /**
     * Get all opinionTypes with opinions count for consultation step.
     *
     * @return array
     */
    public function getAllowedTypesWithOpinionCount(ConsultationStep $step, mixed $allowedTypes)
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->select(
                'ot.id',
                'ot.title',
                'ot.color',
                'ot.isEnabled',
                'ot.slug',
                'ot.defaultFilter',
                'count(o.id) as total_opinions_count'
            )
            ->leftJoin(join: 'ot.Opinions', alias: 'o', conditionType: 'WITH', condition: 'o.published = :enabled AND o.trashedAt IS NULL')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :step')
            ->andWhere('ot IN (:allowedTypes)')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'enabled', value: true)
            ->setParameter(key: 'allowedTypes', value: $allowedTypes)
            ->addGroupBy(groupBy: 'ot')
            ->orderBy(sort: 'ot.position', order: 'ASC')
        ;

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Get all opinionTypes.
     *
     * @return array
     */
    public function getOrderedByPosition()
    {
        $qb = $this->createQueryBuilder(alias: 'ot')->orderBy(sort: 'ot.position', order: 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function getRootOpinionTypes()
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->where(predicates: 'ot.parent IS NULL')
            ->orderBy(sort: 'ot.position', order: 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function findOneByConsultationAndStepAndSlug(
        Consultation $consultation,
        ConsultationStep $step,
        string $slug
    ): ?OpinionType {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->leftJoin(join: 'ot.consultation', alias: 'otc')
            ->leftJoin(join: 'otc.step', alias: 's')
            ->andWhere('ot.slug = :slug')
            ->andWhere('s.slug = :stepSlug')
            ->andWhere('otc.slug = :consultationSlug')
            ->setParameters(parameters: [
                'slug' => $slug,
                'stepSlug' => $step->getSlug(),
                'consultationSlug' => $consultation->getSlug(),
            ])
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getLinkableOpinionTypesForConsultation(Consultation $consultation)
    {
        $qb = $this->createQueryBuilder(alias: 'ot')
            ->addSelect('otat', 'at')
            ->leftJoin(join: 'ot.appendixTypes', alias: 'otat')
            ->leftJoin(join: 'otat.appendixType', alias: 'at')
            ->andWhere('ot.isEnabled = :enabled')
            ->andWhere('ot.linkable = :linkable')
            ->andWhere('ot.consultation = :consultation')
            ->setParameter(key: 'enabled', value: true)
            ->setParameter(key: 'linkable', value: true)
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return $qb->getQuery()->getResult();
    }
}
