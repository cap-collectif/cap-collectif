<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method find($id, $lockMode = null, $lockVersion = null): OpinionVersion
 */
class OpinionVersionRepository extends EntityRepository
{
    use ContributionRepositoryTrait;

    /**
     * @throws NonUniqueResultException
     */
    public function getOneBySlugAndProjectSlugAndStepSlugAndOpinionSlug(
        string $slug,
        string $projectSlug,
        string $stepSlug,
        string $opinionSlug
    ): ?OpinionVersion {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->leftJoin(join: 'v.parent', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere('v.slug = :slug')
            ->andWhere('o.slug = :opinionSlug')
            ->andWhere('s.slug = :stepSlug')
            ->andWhere('p.slug = :projectSlug')
            ->setParameter(key: 'slug', value: $slug)
            ->setParameter(key: 'stepSlug', value: $stepSlug)
            ->setParameter(key: 'projectSlug', value: $projectSlug)
            ->setParameter(key: 'opinionSlug', value: $opinionSlug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getAllIds()
    {
        $qb = $this->createQueryBuilder(alias: 'o')->select(select: 'o.id');

        return $qb->getQuery()->getArrayResult();
    }

    public function getOne(string $id)
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'o')
            ->addSelect('a', 'm', 'argument', 'source')
            ->leftJoin('o.author', 'a')
            ->leftJoin('a.media', 'm')
            ->leftJoin('o.arguments', 'argument', 'WITH', 'argument.trashedStatus IS NULL')
            ->leftJoin('o.sources', 'source', 'WITH', 'source.trashedStatus IS NULL')
            ->andWhere('o.id = :id')
            ->setParameter('id', $id)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getRecentOrdered()
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->select(
                'o.id',
                'o.title',
                'o.createdAt',
                'o.updatedAt',
                'a.username as author',
                'o.published as published',
                'o.trashedAt as trashed',
                'c.title as project'
            )
            ->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.parent', alias: 'op')
            ->leftJoin(join: 'op.consultation', alias: 'opc')
            ->leftJoin(join: 'opc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getArrayById(string $id)
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->select(
                'o.id',
                'o.title',
                'o.createdAt',
                'o.updatedAt',
                'a.username as author',
                'o.published as published',
                'o.trashedAt as trashed',
                'CONCAT(CONCAT(o.comment, \'<hr>\'), o.body) as body',
                'c.title as project'
            )
            ->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.parent', alias: 'op')
            ->leftJoin(join: 'op.consultation', alias: 'opc')
            ->leftJoin(join: 'opc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
            ->where(predicates: 'o.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult(hydrationMode: Query::HYDRATE_ARRAY);
    }

    /**
     * Get trashed or unpublished versions by project.
     */
    public function getTrashedByProject(Project $project)
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->addSelect('op', 's', 'aut', 'm', 'opc')
            ->leftJoin(join: 'o.parent', alias: 'op')
            ->leftJoin(join: 'op.OpinionType', alias: 'ot')
            ->leftJoin(join: 'o.author', alias: 'aut')
            ->leftJoin(join: 'aut.media', alias: 'm')
            ->leftJoin(join: 'op.consultation', alias: 'opc')
            ->leftJoin(join: 'opc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->andWhere('pas.project = :project')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'o.trashedAt', order: 'DESC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function getByContributionQB(Opinion $opinion)
    {
        return $this->getIsEnabledQueryBuilder()
            ->andWhere('o.parent = :opinion')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter('opinion', $opinion)
        ;
    }

    public function countByContribution(Opinion $opinion): int
    {
        $qb = $this->getByContributionQB(opinion: $opinion);
        $qb->select('COUNT(o.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getUnpublishedByContributionAndAuthor(Opinion $opinion, User $author): array
    {
        return $this->createQueryBuilder(alias: 'o')
            ->andWhere('o.parent = :opinion')
            ->andWhere('o.author = :author')
            ->andWhere('o.published = false')
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'opinion', value: $opinion)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getByUser(User $user, ?User $viewer = null)
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'ov')
            ->leftJoin('ov.parent', 'o')
            ->innerJoin('o.consultation', 'oc')
            ->innerJoin('oc.step', 's')
            ->leftJoin('s.projectAbstractStep', 'cas')
            ->leftJoin('cas.project', 'pro')
            ->leftJoin('pro.authors', 'pr_au')
            ->leftJoin('pro.restrictedViewerGroups', 'prvg')
            ->leftJoin('ov.author', 'author')
            ->addSelect('author')
            ->leftJoin('author.media', 'm')
            ->addSelect('m')
            ->leftJoin('ov.votes', 'votes')
            ->addSelect('votes')
            ->andWhere('ov.author = :author')
            ->addOrderBy('ov.createdAt', 'ASC')
            ->setParameter('author', $user)
        ;

        $qb = $this->handleOpinionVersionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getResult();
    }

    public function countByUser(User $user, ?User $viewer = null): int
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'ov')
            ->select('count(DISTINCT ov)')
            ->leftJoin('ov.parent', 'o')
            ->innerJoin('o.consultation', 'oc')
            ->innerJoin('oc.step', 's')
            ->leftJoin('s.projectAbstractStep', 'cas')
            ->leftJoin('cas.project', 'pro')
            ->leftJoin('pro.authors', 'pr_au')
            ->leftJoin('pro.restrictedViewerGroups', 'prvg')
            ->leftJoin('ov.author', 'author')
            ->andWhere('ov.author = :author')
            ->setParameter('author', $user)
        ;

        $qb = $this->handleOpinionVersionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'version')
            ->select('count(DISTINCT version)')
            ->leftJoin('version.parent', 'opinion')
            ->leftJoin('opinion.consultation', 'oc')
            ->andWhere('oc.step IN (:steps)')
            ->andWhere('version.author = :author')
            ->setParameter(
                'steps',
                array_filter(array: $project->getRealSteps(), callback: static fn ($step) => $step->isConsultationStep())
            )
            ->setParameter('author', $author)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $author, ConsultationStep $step): int
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'version')
            ->select('count(DISTINCT version)')
            ->leftJoin('version.parent', 'opinion')
            ->leftJoin('opinion.consultation', 'oc')
            ->andWhere('oc.step = :step')
            ->andWhere('version.author = :author')
            ->setParameter('step', $step)
            ->setParameter('author', $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countByAuthorAndConsultation(User $author, Consultation $consultation): int
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'version')
            ->select('count(DISTINCT version)')
            ->leftJoin('version.parent', 'opinion')
            ->andWhere('opinion.consultation = :consultation')
            ->andWhere('version.author = :author')
            ->setParameter('consultation', $consultation)
            ->setParameter('author', $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countAllByAuthor(User $user, ?User $viewer = null): int
    {
        $qb = $this->createQueryBuilder(alias: 'version');
        $qb->select(select: 'count(DISTINCT version)')
            ->leftJoin(join: 'version.parent', alias: 'o')
            ->innerJoin(join: 'o.consultation', alias: 'oc')
            ->innerJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'pro')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->andWhere('version.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        $qb = $this->handleOpinionVersionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByAuthor(User $user, ?User $viewer = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'version');
        $qb->andWhere('version.author = :author')->setParameter(key: 'author', value: $user);
        $qb->select(select: 'version')
            ->leftJoin(join: 'version.parent', alias: 'o')
            ->innerJoin(join: 'o.consultation', alias: 'oc')
            ->innerJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'pro')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->andWhere('version.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        $qb = $this->handleOpinionVersionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getResult();
    }

    public function countPublishedOpinionVersionByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 'ov');
        $query
            ->select(select: 'count(DISTINCT ov.id)')
            ->innerJoin(join: 'ov.parent', alias: 'o')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :cs')
            ->andWhere('ov.published = 1')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countPublishedOpinionVersionByConsultation(Consultation $consultation): int
    {
        $query = $this->createQueryBuilder(alias: 'ov');
        $query
            ->select(select: 'count(DISTINCT ov.id)')
            ->innerJoin(join: 'ov.parent', alias: 'o')
            ->andWhere('ov.published = 1')
            ->andWhere('o.consultation = :consultation')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedOpinionVersionByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 'ov');
        $query
            ->select(select: 'count(DISTINCT ov.id)')
            ->innerJoin(join: 'ov.parent', alias: 'o')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :cs')
            ->andWhere('ov.published = 1')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedOpinionVersionByConsultation(Consultation $consultation): int
    {
        $query = $this->createQueryBuilder(alias: 'ov');
        $query
            ->select(select: 'count(DISTINCT ov.id)')
            ->innerJoin(join: 'ov.parent', alias: 'o')
            ->andWhere('ov.published = 1')
            ->andWhere('o.consultation = :consultation')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function handleOpinionVersionVisibility(
        QueryBuilder $qb,
        ?User $viewer = null
    ): QueryBuilder {
        if (!$viewer) {
            $qb->andWhere(
                $qb->expr()->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC)
            );
        } elseif (!$viewer->isSuperAdmin()) {
            $qb->setParameter(key: 'viewer', value: $viewer);
            // The call of the function below filters the contributions according to the visibility
            // of the project containing it, as well as the privileges of the connected user.
            $qb = $this->getContributionsViewerCanSee(qb: $qb, viewer: $viewer);
        }

        return $qb;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'a');
        $qb->where(predicates: 'a.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<Opinion>|Paginator<Opinion>
     */
    public function getEnabledByProject(
        Project $project,
        ?Author $excludedAuthor = null,
        bool $orderByRanking = false,
        ?int $limit = null,
        int $page = 1
    ): array|Paginator {
        /* : array|Paginator */ $qb = $this->getIsEnabledQueryBuilder(alias: 'ov')
            ->addSelect('o', 'ot', 's', 'aut', 'm', 'oc')
            ->leftJoin('ov.parent', 'o')
            ->leftJoin('o.OpinionType', 'ot')
            ->leftJoin('ov.author', 'aut')
            ->leftJoin('aut.media', 'm')
            ->innerJoin('o.consultation', 'oc')
            ->innerJoin('oc.step', 's')
            ->leftJoin('s.projectAbstractStep', 'cas')
            ->andWhere('cas.project = :project')
            ->andWhere('ov.trashedAt IS NULL')
            ->setParameter('project', $project)
        ;
        if (null !== $excludedAuthor) {
            $qb->andWhere('aut.id != :author')->setParameter('author', $excludedAuthor);
        }

        if ($orderByRanking) {
            $qb
                ->orderBy('ov.ranking', 'ASC')
                ->addOrderBy('ov.votesCountOk', 'DESC')
                ->addOrderBy('ov.votesCountNok', 'ASC')
                ->addOrderBy('ov.updatedAt', 'DESC')
            ;
        }

        $qb->addOrderBy('ov.updatedAt', 'DESC');

        if (null !== $limit && 0 < $limit) {
            $query = $qb
                ->getQuery()
                ->setFirstResult(($page - 1) * $limit)
                ->setMaxResults($limit)
            ;

            return new Paginator(query: $query);
        }

        return $qb->getQuery()->getResult();
    }

    protected function getIsEnabledQueryBuilder($alias = 'o')
    {
        return $this->createQueryBuilder(alias: $alias)->andWhere($alias . '.published = true');
    }
}
