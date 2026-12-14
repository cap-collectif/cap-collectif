<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Interfaces\ProjectOwner;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Traits\ProjectVisibilityTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|Project[] findAll()
 */
class ProjectRepository extends EntityRepository implements SluggableRepositoryInterface
{
    use ProjectVisibilityTrait;

    /**
     * @return array<Project>
     */
    public function findPublicNonArchivedWithSteps(?string $locale = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->addSelect('pas', 'step')
            ->innerJoin(join: 'p.steps', alias: 'pas')
            ->innerJoin(join: 'pas.step', alias: 'step')
            ->andWhere('p.visibility = :visibility')
            ->andWhere('p.archived = :archived')
            ->setParameter(key: 'visibility', value: ProjectVisibilityMode::VISIBILITY_PUBLIC)
            ->setParameter(key: 'archived', value: false)
            ->orderBy(sort: 'p.publishedAt', order: 'DESC')
            ->addOrderBy(sort: 'pas.position', order: 'ASC')
        ;

        if (null !== $locale) {
            $qb->leftJoin(join: 'p.locale', alias: 'locale')
                ->andWhere('p.locale IS NULL OR locale.code = :locale')
                ->setParameter(key: 'locale', value: $locale)
            ;
        }

        return $qb->getQuery()->getResult();
    }

    public function findAllIdsWithSlugs(): array
    {
        $qb = $this->createQueryBuilder(alias: 'p');

        return $qb
            ->select('p.id', 'p.slug')
            ->getQuery()
            ->getArrayResult()
        ;
    }

    public function findAllWithSteps()
    {
        $qb = $this->createQueryBuilder(alias: 'p');

        return $qb
            ->addSelect('pas', 'step', 'status', 'theme')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 'step')
            ->leftJoin(join: 'step.statuses', alias: 'status')
            ->leftJoin(join: 'p.themes', alias: 'theme')
            ->getQuery()
            ->getResult()
        ;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'p');
        $qb->addSelect('theme', 'cover', 'authors', 'positioner', 'pas', 'step', 'district')
            ->leftJoin(join: 'p.themes', alias: 'theme', conditionType: 'WITH', condition: 'theme.isEnabled = true')
            ->leftJoin(join: 'p.projectDistrictPositioners', alias: 'positioner')
            ->leftJoin(join: 'positioner.district', alias: 'district')
            ->leftJoin(join: 'p.cover', alias: 'cover')
            ->leftJoin(join: 'p.authors', alias: 'authors')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 'step')
            ->where(predicates: 'p.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public static function getOneWithoutVisibilityCacheKey(string $slug): string
    {
        return 'ProjectRepository_getOneWithoutVisibility_resultcache_' . $slug;
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getOneWithoutVisibility(string $slug): ?Project
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->addSelect('theme', 'cover', 'authors', 'positioner', 'pas', 'step', 'district')
            ->leftJoin(join: 'p.themes', alias: 'theme', conditionType: 'WITH', condition: 'theme.isEnabled = true')
            ->leftJoin(join: 'p.projectDistrictPositioners', alias: 'positioner')
            ->leftJoin(join: 'positioner.district', alias: 'district')
            ->leftJoin(join: 'p.cover', alias: 'cover')
            ->leftJoin(join: 'p.authors', alias: 'authors')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 'step')
            ->andWhere('p.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->enableResultCache(lifetime: 60, resultCacheId: self::getOneWithoutVisibilityCacheKey(slug: $slug))
            ->getOneOrNullResult()
        ;
    }

    public function getBySlug(string $slug): ?Project
    {
        return $this->getOneWithoutVisibility(slug: $slug);
    }

    public function getByUser(User $user, $viewer = null)
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->addSelect('a', 'u', 't')
            ->leftJoin(join: 'p.projectType', alias: 't')
            ->leftJoin(join: 'p.authors', alias: 'a')
            ->leftJoin(join: 'a.user', alias: 'u')
            ->andWhere('u = :user')
            ->setParameter(key: 'user', value: $user)
            ->orderBy(sort: 'p.updatedAt', order: 'DESC')
        ;

        return $qb->getQuery()->execute();
    }

    /**
     * @param array{field: string, direction: string} $orderBy
     *
     * @return Project[]
     */
    public function getByOwnerPaginated(
        ProjectOwner $owner,
        int $offset,
        int $limit,
        ?User $viewer = null,
        array $orderBy = ['field' => 'publishedAt', 'direction' => 'DESC'],
        ?int $status = null,
        ?string $term = null
    ): array {
        $qb = $this->getByOwnerQueryBuilder(owner: $owner, viewer: $viewer)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->orderBy(sort: "p.{$orderBy['field']}", order: $orderBy['direction'])
        ;

        if (!empty($term)) {
            $qb->andWhere('p.title LIKE :term')
                ->setParameter(key: 'term', value: '%' . $term . '%')
            ;
        }

        $projects = $qb->getQuery()->getResult();

        if (null !== $status) {
            $projects = array_filter(array: $projects, callback: fn (Project $project) => $project->getCurrentStepState() === $status);
        }

        return $projects;
    }

    public function countByOwner(ProjectOwner $owner, ?User $viewer = null): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, viewer: $viewer)
            ->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByOwnerQueryBuilder(ProjectOwner $owner, ?User $viewer = null): QueryBuilder
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->leftJoin(join: $owner instanceof User ? 'p.owner' : 'p.organizationOwner', alias: 'o')
            ->andWhere('o.id = :ownerId')
            ->setParameter(key: 'ownerId', value: $owner->getId())
            ->orderBy(sort: 'p.updatedAt', order: 'DESC')
        ;

        if ($owner instanceof Organization && $viewer && $viewer->isMemberOfOrganization(organization: $owner)) {
            $qb->orWhere('authors.organization = :ownerId');
        }

        return $qb;
    }

    public function getProjectsViewerCanSeeQueryBuilder($viewer = null): QueryBuilder
    {
        $visibility = $this->getVisibilityForViewer(viewer: $viewer);

        $qb = $this->createQueryBuilder(alias: 'p')
            ->addSelect(select: 'authors')
            ->leftJoin(join: 'p.authors', alias: 'authors')
            ->leftJoin(join: 'p.restrictedViewerGroups', alias: 'pvg')
            ->orWhere('p.visibility IN (:visibility)')
            ->setParameter(key: 'visibility', value: $visibility)
        ;

        $viewerGroups = $viewer instanceof User ? $viewer->getUserGroupIds() : [];

        if ($viewer instanceof User && !$viewer->isSuperAdmin()) {
            if ($viewerGroups) {
                $qb->orWhere(
                    $qb
                        ->expr()
                        ->andX(
                            $qb->expr()->eq(x: 'p.visibility', y: ':custom'),
                            $qb->expr()->in(x: 'pvg.id', y: ':pvgId')
                        )
                );
                $qb->setParameter(key: 'custom', value: ProjectVisibilityMode::VISIBILITY_CUSTOM);
                $qb->setParameter(key: 'pvgId', value: $viewerGroups);
            }
            $qb->orWhere(
                $qb
                    ->expr()
                    ->andX(
                        $qb->expr()->eq(x: 'p.visibility', y: ':me'),
                        $qb->expr()->eq(x: 'authors.user', y: ':viewer')
                    )
            );
            $qb->setParameter(key: 'me', value: ProjectVisibilityMode::VISIBILITY_ME);
            $qb->setParameter(key: 'viewer', value: $viewer);
        }

        return $qb;
    }

    public function getByUserPublicPaginated(User $user, int $offset, int $limit): Paginator
    {
        $query = $this->getUserProjectPublicQueryBuilder(user: $user);
        $query->addSelect(select: 'u');
        $query->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return new Paginator(query: $query);
    }

    public function countPublicPublished(User $user): int
    {
        $query = $this->getUserProjectPublicQueryBuilder(user: $user);

        $query->select(select: 'COUNT(DISTINCT(p.id))');

        return $query->getQuery()->getSingleScalarResult();
    }

    public function getProjectAuthorsId($viewer = null, $order = 'DESC')
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->select(select: 'organization.id as oid, u.id as uid')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'pa.organization', alias: 'organization')
            ->leftJoin(join: 'pa.user', alias: 'u')
            ->andWhere('u.id IS NOT NULL OR organization.id IS NOT NULL')
            ->orderBy(sort: 'pa.createdAt', order: $order)
            ->addOrderBy(sort: 'pa.id', order: $order)
        ;

        return $qb->getQuery()->execute();
    }

    public function getSearchResults(
        int $nbByPage = 8,
        int $page = 1,
        $theme = null,
        $sort = null,
        $term = null,
        $type = null,
        $viewer = null
    ): Paginator {
        if ($page < 1) {
            throw new \InvalidArgumentException(message: sprintf('The argument "page" cannot be lower than 1 (current value: "%s")', $page));
        }

        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer);

        $qb->addSelect('t', 'pas', 's', 'pov')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->leftJoin(join: 't.translations', alias: 'translation')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 's')
            ->leftJoin(join: 'p.cover', alias: 'pov')
            ->leftJoin(join: 'p.projectType', alias: 'projectType')
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        if (null !== $theme && Theme::FILTER_ALL !== $theme) {
            $qb->andWhere('translations.slug = :theme')->setParameter(key: 'theme', value: $theme);
        }

        if (null !== $term) {
            $qb->andWhere('p.title LIKE :term')->setParameter(key: 'term', value: '%' . $term . '%');
        }

        if (null !== $type) {
            $qb->andWhere('projectType.slug = :type')->setParameter(key: 'type', value: $type);
        }

        if (
            isset(Project::$sortOrder[$sort])
            && Project::SORT_ORDER_CONTRIBUTIONS_COUNT === Project::$sortOrder[$sort]
        ) {
            $qb->orderBy(sort: 'p.contributionsCount', order: 'DESC');
        } else {
            $qb->orderBy(sort: 'p.publishedAt', order: 'DESC');
        }

        $query = $qb->getQuery();

        if ($nbByPage > 0) {
            $query->setFirstResult(firstResult: ($page - 1) * $nbByPage)->setMaxResults(maxResults: $nbByPage);
        }

        return new Paginator(query: $query);
    }

    public function getLastPublished($limit = 1, $offset = 0, $viewer = null): array
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->addSelect('t', 'pas', 's', 'pov', 'pvg')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 's')
            ->leftJoin(join: 'p.cover', alias: 'pov')
            ->leftJoin(join: 'p.projectType', alias: 'type')
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        $results = new Paginator(query: $qb, fetchJoinCollection: $fetchJoin = true);
        $projects = [];
        foreach ($results as $project) {
            $projects[] = $project;
        }

        return $projects;
    }

    public function getProjectsByTheme(Theme $theme, $viewer = null): array
    {
        $query = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->addSelect('t', 'pas', 's', 'pov')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->leftJoin(join: 'p.steps', alias: 'pas')
            ->leftJoin(join: 'pas.step', alias: 's')
            ->leftJoin(join: 'p.cover', alias: 'pov')
            ->leftJoin(join: 'p.projectType', alias: 'type')
            ->andWhere('t = :theme')
            ->setParameter(key: 'theme', value: $theme)
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        return $query->getQuery()->getResult();
    }

    public function countPublished($viewer = null): int
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)->select(select: 'COUNT(p.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getDistinctProjectTypesUsedByProjects($viewer = null): array
    {
        $projects = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $viewer)
            ->getQuery()
            ->getResult()
        ;

        return $this->createQueryBuilder(alias: 'p')
            ->select(select: 'DISTINCT(p.projectType) as id')
            ->addSelect(select: 'pt.title, pt.slug, pt.color')
            ->leftJoin(join: 'p.projectType', alias: 'pt')
            ->where(predicates: 'p IN (:projects)')
            ->andWhere('p.projectType IS NOT NULL')
            ->orderBy(sort: 'p.projectType', order: 'ASC')
            ->setParameter(key: 'projects', value: $projects)
            ->getQuery()
            ->useQueryCache(bool: true)
            ->useResultCache(useCache: true, lifetime: 60)
            ->getArrayResult()
        ;
    }

    public function getAssignedProjects(User $user): array
    {
        /*
         *  THE PURE SQL QUERY
         *
         *  SELECT DISTINCT(project.id) as id
         *  FROM project
         *  LEFT JOIN  project_abstractstep pa ON pa.project_id = project.id
         *  LEFT JOIN  step ON step.id = pa.step_id
         *  LEFT JOIN  proposal_form pf ON pf.step_id = step.id
         *  LEFT JOIN proposal ON proposal.proposal_form_id = pf.id
         *  LEFT JOIN proposal_supervisor supervisor ON supervisor.proposal_id = proposal.id
         *  LEFT JOIN proposal_analyst analyst ON analyst.proposal_id = proposal.id
         *  LEFT JOIN proposal_decision_maker decision_maker ON decision_maker.proposal_id = proposal.id
         *  WHERE supervisor.supervisor_id ='user523'
         *  OR  analyst.analyst_id ='user523'
         *  OR  decision_maker.decision_maker_id ='user523';
         */

        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'id', alias: 'id');

        $query = $this->getEntityManager()
            ->createNativeQuery(
                sql: 'SELECT DISTINCT(project.id) as id
                   FROM project
                   LEFT JOIN  project_abstractstep pa ON pa.project_id = project.id
                   LEFT JOIN  step ON step.id = pa.step_id
                   LEFT JOIN  proposal_form pf ON pf.step_id = step.id
                   LEFT JOIN proposal ON proposal.proposal_form_id = pf.id
                   LEFT JOIN proposal_supervisor supervisor ON supervisor.proposal_id = proposal.id
                   LEFT JOIN proposal_analyst analyst ON analyst.proposal_id = proposal.id
                   LEFT JOIN proposal_decision_maker decision_maker ON decision_maker.proposal_id = proposal.id
                   WHERE supervisor.supervisor_id = :userId
                   OR  analyst.analyst_id = :userId
                   OR  decision_maker.decision_maker_id = :userId',
                rsm: $rsm
            )
            ->setParameter(key: 'userId', value: $user->getId())
        ;
        $projectIds = $query->getResult();

        return $this->createQueryBuilder(alias: 'p')
            ->andWhere('p.id IN (:projectIds)')
            ->setParameter(key: 'projectIds', value: $projectIds)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByDistrict(
        GlobalDistrict $district,
        $user,
        int $offset,
        int $limit
    ): Paginator {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $user);

        $qb->leftJoin(join: 'p.projectDistrictPositioners', alias: 'pd')
            ->andWhere('pd.district = :district')
            ->setParameter(key: 'district', value: $district)
        ;

        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $query);
    }

    public function countByDistrict(GlobalDistrict $district, $user): int
    {
        $qb = $this->getProjectsViewerCanSeeQueryBuilder(viewer: $user);

        $qb->select(select: 'COUNT(p.id)')
            ->leftJoin(join: 'p.projectDistrictPositioners', alias: 'pd')
            ->andWhere('pd.district = :district')
            ->setParameter(key: 'district', value: $district)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findMediatorProjectsByUser(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->join(join: 'p.steps', alias: 'pas')
            ->join(join: 'pas.step', alias: 's')
            ->join(join: 's.mediators', alias: 'm')
            ->where(predicates: 'm.user = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getResult();
    }

    private function getUserProjectPublicQueryBuilder(User $user): QueryBuilder
    {
        return $this->getProjectsViewerCanSeeQueryBuilder(viewer: $user)
            ->innerJoin(join: 'authors.user', alias: 'u', conditionType: Expr\Join::WITH, condition: 'u = :user')
            ->andWhere('p.visibility = :visibility')
            ->setParameter(key: 'user', value: $user)
            ->setParameter(key: 'visibility', value: ProjectVisibilityMode::VISIBILITY_PUBLIC)
        ;
    }
}
