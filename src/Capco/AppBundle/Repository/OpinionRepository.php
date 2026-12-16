<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Entity\Steps\AbstractStep;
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
 * @method find($id, $lockMode = null, $lockVersion = null): Opinion
 */
class OpinionRepository extends EntityRepository
{
    use ContributionRepositoryTrait;

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->addSelect('aut', 'oc', 'oot', 'autm', 'ocs')
            ->leftJoin(join: 'o.author', alias: 'aut')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'o.OpinionType', alias: 'oot')
            ->leftJoin(join: 'aut.media', alias: 'autm')
            ->leftJoin(join: 'oc.step', alias: 'ocs')
            ->where(predicates: 'o.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getOpinionsByProject(string $projectId, ?int $limit = null, ?int $offset = null): array
    {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
            ->andWhere($qb->expr()->eq(x: 'c.id', y: ':projectId'))
            ->setParameter(key: ':projectId', value: $projectId)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<int, Opinion>
     */
    public function getOpinionsByConsultationStepWithUserConfirmed(ConsultationStep $consultationStep, int $offset, int $limit): array
    {
        $cstepId = $consultationStep->getId();
        $query = $this->createQueryBuilder(alias: 'o');
        $query->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.consultation', alias: 'cs')
            ->andWhere('a.confirmationToken IS NULL')
            ->andWhere('cs.step = :consultationStep')
            ->setParameter(key: ':consultationStep', value: $cstepId)
            ->orderBy(sort: 'o.createdAt', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $query->getQuery()->getResult();
    }

    public function getOpinionsByConsultationStepWithUserConfirmedCount(ConsultationStep $consultationStep): int
    {
        $query = $this->getOpinionsByConsultationStepWithUserConfirmedQuery(consultationStep: $consultationStep);
        $query->select(select: 'COUNT(o.id)');

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    /**
     * @return iterable<Opinion>
     */
    public function getOpinionsByConsultationStepWithUserConfirmedIterator(ConsultationStep $consultationStep): iterable
    {
        $query = $this->getOpinionsByConsultationStepWithUserConfirmedQuery(consultationStep: $consultationStep);
        $opinionsQuery = $query->orderBy(sort: 'o.createdAt', order: 'DESC');

        return $opinionsQuery->getQuery()->toIterable();
    }

    public function getRecentOrdered(): array
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->select(
                'o.id',
                'o.title',
                'o.createdAt',
                'o.updatedAt',
                'a.username as author',
                'o.published',
                'o.trashedAt as trashed',
                'c.title as project'
            )
            ->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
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
                'o.published',
                'o.trashedAt as trashed',
                'o.body as body',
                'c.title as project'
            )
            ->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
            ->where(predicates: 'o.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult(hydrationMode: Query::HYDRATE_ARRAY);
    }

    public function getOne(string $id)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('a', 'm', 'ot', 'oc', 'ocs', 'appendix')
            ->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'a.media', alias: 'm')
            ->leftJoin(join: 'o.OpinionType', alias: 'ot')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'ocs')
            ->leftJoin(join: 'o.appendices', alias: 'appendix')
            ->andWhere('o.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getOneBySlugAndProjectSlugAndStepSlug(
        string $slug,
        string $projectSlug,
        string $stepSlug
    ): ?Opinion {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->leftJoin(join: 'pas.project', alias: 'p')
            ->andWhere('o.slug = :slug')
            ->andWhere('s.slug = :stepSlug')
            ->andWhere('p.slug = :projectSlug')
            ->setParameter(key: 'slug', value: $slug)
            ->setParameter(key: 'stepSlug', value: $stepSlug)
            ->setParameter(key: 'projectSlug', value: $projectSlug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Get all trashed or unpublished opinions.
     */
    public function getTrashedByProject(Project $project)
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->addSelect('ot', 'oc', 's', 'aut', 'm', 'oc')
            ->leftJoin(join: 'o.OpinionType', alias: 'ot')
            ->leftJoin(join: 'o.author', alias: 'aut')
            ->leftJoin(join: 'aut.media', alias: 'm')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
            ->andWhere('pas.project = :project')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'o.trashedAt', order: 'DESC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function countByAuthorAndProject(User $user, Project $project): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'count(DISTINCT o)')
            ->andWhere('o.author = :author')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step IN (:steps)')
            ->setParameter(
                key: 'steps',
                value: array_filter(array: $project->getRealSteps(), callback: fn ($step) => $step->isConsultationStep())
            )
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $user, ConsultationStep $step): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'count(DISTINCT o)')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :step')
            ->andWhere('o.author = :author')
            ->setParameter(key: 'author', value: $user)
            ->setParameter(key: 'step', value: $step)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countByAuthorAndConsultation(User $user, Consultation $consultation): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'count(DISTINCT o)')
            ->andWhere('o.consultation = :consultation')
            ->andWhere('o.author = :author')
            ->setParameter(key: 'author', value: $user)
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countAllByAuthor(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->select(select: 'count(DISTINCT o)')
            ->andWhere('o.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByAuthor(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->andWhere('o.author = :author')->setParameter(key: 'author', value: $user);

        return $qb->getQuery()->getResult();
    }

    public function handleOpinionVisibility(QueryBuilder $qb, ?User $viewer): QueryBuilder
    {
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

    public function getByUser(
        User $user,
        ?User $viewer,
        $limit = 50,
        $offset = 0,
        bool $includeTrashed = false
    ) {
        $qb = $this->getIsEnabledQueryBuilder()
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pAs')
            ->leftJoin(join: 'pAs.project', alias: 'pro')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->andWhere('o.author = :author')
            ->andWhere('o.published = true')
            ->andWhere('step.isEnabled = true')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->setParameter(key: 'author', value: $user)
        ;

        if (!$includeTrashed) {
            $qb->andWhere('o.trashedAt IS NULL');
        }
        $qb = $this->handleOpinionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getResult();
    }

    public function countByUser(User $user, bool $includeTrashed = false, ?User $viewer = null): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(o.id)')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pAs')
            ->leftJoin(join: 'pAs.project', alias: 'pro')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->andWhere('o.author = :author')
            ->andWhere('o.published = true')
            ->andWhere('step.isEnabled = true')
            ->setParameter(key: 'author', value: $user)
        ;

        if (!$includeTrashed) {
            $qb->andWhere('o.trashedAt IS NULL');
        }

        $qb = $this->handleOpinionVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countByOpinionType(
        OpinionType $opinionType,
        ?string $author = null,
        bool $includeTrashed = false,
        ?User $viewer = null
    ): int {
        $bypassVisibilityCheck = false;
        $consultation = $opinionType->getConsultation();
        $consultationOwner = $consultation->getOwner();
        if ($viewer && $viewer->getOrganization() === $consultationOwner) {
            $bypassVisibilityCheck = true;
        }

        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(o)')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pAs')
            ->leftJoin(join: 'pAs.project', alias: 'pro')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->andWhere('o.OpinionType = :opinionTypeId')
            ->setParameter(key: 'opinionTypeId', value: $opinionType)
        ;

        if ($author) {
            $qb->andWhere('o.author = :author')->setParameter(key: 'author', value: $author);
        }

        if (!$includeTrashed) {
            $qb->andWhere('o.trashedAt IS NULL');
        }

        if (!$bypassVisibilityCheck) {
            $qb = $this->handleOpinionVisibility(qb: $qb, viewer: $viewer);
        }

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countByStep(AbstractStep $step, bool $includeTrashed = false): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(o)')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        if (!$includeTrashed) {
            $qb->andWhere('o.trashedAt IS NULL');
        }

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function getUnpublishedByConsultationAndAuthor(
        Consultation $consultation,
        User $author
    ): array {
        return $this->createQueryBuilder(alias: 'o')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :step')
            ->andWhere('o.published = false')
            ->andWhere('o.author = :author')
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'step', value: $consultation->getStep())
            ->getQuery()
            ->getResult()
        ;
    }

    public function findFollowingOpinionByUser(
        User $user,
        int $first = 0,
        int $offset = 100
    ): Paginator {
        $query = $this->createQueryBuilder(alias: 'o')
            ->leftJoin(join: 'o.followers', alias: 'f')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'project_abstract_step')
            ->leftJoin(join: 'project_abstract_step.project', alias: 'project')
            ->andWhere('f.user = :user')
            ->andWhere('f.opinion IS NOT NULL')
            ->andWhere('project.opinionCanBeFollowed = true')
            ->setParameter(key: 'user', value: $user)
            ->setMaxResults(maxResults: $offset)
            ->setFirstResult(firstResult: $first)
        ;

        return new Paginator(query: $query);
    }

    public function countFollowingOpinionByUser(User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'o');
        $query
            ->select(select: 'COUNT(o.id)')
            ->leftJoin(join: 'o.followers', alias: 'f')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'project_abstract_step')
            ->leftJoin(join: 'project_abstract_step.project', alias: 'project')
            ->andWhere('f.user = :user')
            ->andWhere('f.opinion IS NOT NULL')
            ->andWhere('project.opinionCanBeFollowed = true')
            ->setParameter(key: 'user', value: $user)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countPublishedContributionsByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 'o');
        $query
            ->select(select: 'COUNT(o.id)')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :cs')
            ->andWhere('o.published = 1')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countPublishedContributionsByConsultation(Consultation $consultation): int
    {
        $query = $this->createQueryBuilder(alias: 'o');
        $query
            ->select(select: 'COUNT(o.id)')
            ->andWhere('o.published = 1')
            ->andWhere('o.consultation = :consultation')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedContributionsByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 'o');
        $query
            ->select(select: 'COUNT(o.id)')
            ->innerJoin(join: 'o.consultation', alias: 'oc', conditionType: 'WITH', condition: 'oc.step = :cs')
            ->andWhere('o.published = 1')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedContributionsByConsultation(Consultation $consultation): int
    {
        $query = $this->createQueryBuilder(alias: 'o');
        $query
            ->select(select: 'COUNT(o.id)')
            ->andWhere('o.published = 1')
            ->andWhere('o.consultation = :consultation')
            ->andWhere('o.trashedAt IS NOT NULL')
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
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
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('ot', 'oc', 's', 'aut', 'm')
            ->leftJoin(join: 'o.OpinionType', alias: 'ot')
            ->leftJoin(join: 'o.Author', alias: 'aut')
            ->leftJoin(join: 'aut.media', alias: 'm')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->andWhere('cas.project = :project')
            ->andWhere('o.trashedAt IS NULL')
            ->setParameter(key: 'project', value: $project)
        ;
        if (null !== $excludedAuthor) {
            $qb->andWhere('aut.id != :author')->setParameter(key: 'author', value: $excludedAuthor);
        }

        if ($orderByRanking) {
            $qb
                ->orderBy(sort: 'o.ranking', order: 'ASC')
                ->addOrderBy(sort: 'o.votesCountOk', order: 'DESC')
                ->addOrderBy(sort: 'o.votesCountNok', order: 'ASC')
                ->addOrderBy(sort: 'o.updatedAt', order: 'DESC')
            ;
        }

        $qb->addOrderBy(sort: 'o.updatedAt', order: 'DESC');

        if (null !== $limit && 0 < $limit) {
            $query = $qb
                ->getQuery()
                ->setFirstResult(firstResult: ($page - 1) * $limit)
                ->setMaxResults(maxResults: $limit)
            ;

            return new Paginator(query: $query);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Back-office list, ordered by title like the former Sonata list.
     *
     * @return Opinion[]
     */
    public function getAdminPaginated(User $viewer, ?string $search, int $offset, int $limit): array
    {
        return $this->getAdminQueryBuilder(viewer: $viewer, search: $search)
            ->addSelect('author', 'opinionType')
            ->leftJoin(join: 'o.author', alias: 'author')
            ->leftJoin(join: 'o.OpinionType', alias: 'opinionType')
            ->orderBy(sort: 'o.title', order: 'ASC')
            // Tie-breaker: several opinions can share the same title.
            ->addOrderBy(sort: 'o.id', order: 'ASC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countAdmin(User $viewer, ?string $search): int
    {
        return (int) $this->getAdminQueryBuilder(viewer: $viewer, search: $search)
            ->select(select: 'COUNT(o.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return iterable<Opinion>
     */
    public function iterateAdmin(User $viewer, ?string $search): iterable
    {
        return $this->getAdminQueryBuilder(viewer: $viewer, search: $search)
            ->orderBy(sort: 'o.title', order: 'ASC')
            ->addOrderBy(sort: 'o.id', order: 'ASC')
            ->getQuery()
            ->toIterable()
        ;
    }

    protected function getIsEnabledQueryBuilder($alias = 'o'): QueryBuilder
    {
        return $this->createQueryBuilder(alias: $alias)->andWhere($alias . '.published = true');
    }

    /**
     * Same scope as the former Sonata list (OpinionAdmin::createQuery()): a super admin sees every opinion, another
     * administrator only the opinions of the projects visible to administrators, or of the private projects they author.
     * The search matches the title of the opinion, the name of its author or the title of its project.
     */
    private function getAdminQueryBuilder(User $viewer, ?string $search): QueryBuilder
    {
        $search = trim(string: $search ?? '');
        $hasSearch = '' !== $search;
        $isLimitedToVisibleProjects = !$viewer->isSuperAdmin();
        $qb = $this->createQueryBuilder(alias: 'o');

        // Only many-to-one joins and an EXISTS on the project authors: the SQL limit counts opinions, not joined rows.
        // Left joins: a super admin also finds the opinions that are not attached to a project.
        if ($hasSearch || $isLimitedToVisibleProjects) {
            $qb
                ->leftJoin(join: 'o.consultation', alias: 'adminConsultation')
                ->leftJoin(join: 'adminConsultation.step', alias: 'adminStep')
                ->leftJoin(join: 'adminStep.projectAbstractStep', alias: 'adminProjectAbstractStep')
                ->leftJoin(join: 'adminProjectAbstractStep.project', alias: 'adminProject')
            ;
        }

        if ($hasSearch) {
            $qb
                ->leftJoin(join: 'o.author', alias: 'adminAuthor')
                ->andWhere(
                    $qb->expr()->orX(
                        'o.title LIKE :search',
                        'adminAuthor.username LIKE :search',
                        'adminProject.title LIKE :search'
                    )
                )
                ->setParameter(key: 'search', value: "%{$search}%")
            ;
        }

        if (!$isLimitedToVisibleProjects) {
            return $qb;
        }

        return $qb
            ->andWhere(
                $qb->expr()->orX(
                    'adminProject.visibility >= :adminVisibility',
                    $qb->expr()->andX(
                        'adminProject.visibility = :meVisibility',
                        sprintf(
                            'EXISTS (SELECT adminProjectAuthor.id FROM %s adminProjectAuthor WHERE adminProjectAuthor.project = adminProject AND adminProjectAuthor.user = :viewer)',
                            ProjectAuthor::class
                        )
                    )
                )
            )
            ->setParameter(key: 'adminVisibility', value: ProjectVisibilityMode::VISIBILITY_ADMIN)
            ->setParameter(key: 'meVisibility', value: ProjectVisibilityMode::VISIBILITY_ME)
            ->setParameter(key: 'viewer', value: $viewer)
        ;
    }

    private function getOpinionsByConsultationStepWithUserConfirmedQuery(ConsultationStep $consultationStep): QueryBuilder
    {
        $cstepId = $consultationStep->getId();
        $query = $this->createQueryBuilder(alias: 'o');
        $query->leftJoin(join: 'o.author', alias: 'a')
            ->leftJoin(join: 'o.consultation', alias: 'cs')
            ->andWhere('a.confirmationToken IS NULL')
            ->andWhere('cs.step = :consultationStep')
            ->setParameter(key: ':consultationStep', value: $cstepId)
        ;

        return $query;
    }
}
