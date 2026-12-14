<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;

class AbstractStepRepository extends EntityRepository implements SluggableStepRepositoryInterface
{
    public static function createOrderedByCritera(array $orderings): Criteria
    {
        return Criteria::create()->orderBy(orderings: $orderings);
    }

    public static function createSlugCriteria(string $slug): Criteria
    {
        return Criteria::create()->andWhere(expression: Criteria::expr()->eq(field: 'slug', value: $slug));
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getOneBySlugAndProjectSlug(string $slug, string $projectSlug): ?AbstractStep
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere('s.slug = :slug')
            ->andWhere('p.slug = :projectSlug')
            ->setParameter(key: 'slug', value: $slug)
            ->setParameter(key: 'projectSlug', value: $projectSlug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getByIdWithCache(string $id): ?AbstractStep
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->andWhere('s.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->useResultCache(useCache: true, lifetime: 60)
            ->getOneOrNullResult()
        ;
    }

    public function getByProjectSlug(string $slug): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('p', 'pas')
            ->leftJoin('s.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->andWhere('p.slug = :project')
            ->setParameter('project', $slug)
            ->addOrderBy('pas.position', 'ASC')
        ;

        return $qb->getQuery()->execute();
    }

    /**
     * @return AbstractStep[]
     */
    public function getAllStepsByCollectStepOrSelectionStep(): array
    {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb->andWhere($qb->expr()->orX(
            $qb->expr()->isInstanceOf('s', CollectStep::class),
            $qb->expr()->isInstanceOf('s', SelectionStep::class),
        ));

        return $qb->getQuery()->execute();
    }

    public function getStepEndingBetween(\DateTimeInterface $before, \DateTimeInterface $after): array
    {
        return $this->getIsEnabledQueryBuilder()
            ->andWhere('s.endAt IS NOT NULL')
            ->andWhere('s.endAt BETWEEN :before AND :after')
            ->setParameter('before', $before)
            ->setParameter('after', $after)
            ->getQuery()
            ->execute()
        ;
    }

    public function findOneByProjectAndStepLabel(Project $project, string $stepLabel): AbstractStep
    {
        $qb = $this->createQueryBuilder(alias: 'asStep')
            ->join(join: 'asStep.projectAbstractStep', alias: 'paStep')
            ->where(predicates: 'asStep.label = :label')
            ->andWhere('paStep.project = :project')
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'label', value: $stepLabel)
        ;

        return $qb->getQuery()->getSingleResult();
    }

    public function getPaginator($limit, $offset): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 's');

        $qb->setMaxResults(maxResults: $limit)->setFirstResult(firstResult: $offset);

        return new Paginator(query: $qb);
    }

    /**
     * @return array<AbstractStep>
     */
    public function findAllExceptDebateQuestionnaire(): array
    {
        return $this->createQueryBuilder(alias: 's')
            ->where(predicates: 's NOT INSTANCE OF :debateStep')
            ->andWhere('s NOT INSTANCE OF :questionnaireStep')
            ->setParameter(key: 'debateStep', value: $this->_em->getClassMetadata(className: DebateStep::class))
            ->setParameter(key: 'questionnaireStep', value: $this->_em->getClassMetadata(className: QuestionnaireStep::class))
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return AbstractStep[]
     */
    public function getAllStepsByCollectStep(): array
    {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb->andWhere($qb->expr()->isInstanceOf('cs', CollectStep::class));

        return $qb->getQuery()->execute();
    }

    public function getBySlug(string $slug, string $projectSlug): ?AbstractStep
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere('s.slug = :slug')
            ->andWhere('p.slug = :projectSlug')
            ->setParameter(key: 'slug', value: $slug)
            ->setParameter(key: 'projectSlug', value: $projectSlug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    protected function getIsEnabledQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 's')
            ->andWhere('s.isEnabled = :isEnabled')
            ->setParameter(key: 'isEnabled', value: true)
        ;
    }
}
