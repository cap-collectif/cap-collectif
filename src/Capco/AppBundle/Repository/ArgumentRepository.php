<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ArgumentOrderField;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Model\Argumentable;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\AppBundle\Traits\LocaleRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ArgumentRepository extends EntityRepository
{
    use ContributionRepositoryTrait;
    use LocaleRepositoryTrait;

    /**
     * @return array<int, string>
     */
    public function findPaginated(
        ?string $search,
        ?string $field,
        ?string $direction,
        int $offset = 0,
        int $limit = 50
    ): array {
        $qb = $this->createQueryBuilder(alias: 'arg')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;
        if (ArgumentOrderField::CREATED_AT === $field) {
            $qb->addOrderBy(sort: 'arg.createdAt', order: $direction);
        }
        if (ArgumentOrderField::UPDATED_AT === $field) {
            $qb->addOrderBy(sort: 'arg.updatedAt', order: $direction);
        }
        if ($search) {
            $alias = $qb->getRootAliases()[0];
            $this->searchByBodyOrAuthorUsername(qb: $qb, search: $search, alias: $alias);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function getTotalArgumentsBySearchQuery(
        ?string $search = null
    ): int {
        $qb = $this->createQueryBuilder(alias: 'arg');
        if ($search) {
            $this->searchByBodyOrAuthorUsername(qb: $qb, search: $search, alias: 'arg');
        }
        $qb->select(select: 'COUNT(arg.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countAllByUsersId(array $ids): array
    {
        $qb = $this->getIsEnabledQueryBuilder();

        return $qb
            ->select('aut.id as user_id, COUNT(a.id) AS totalCount')
            ->leftJoin('a.author', 'aut')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->leftJoin('oc.step', 'cs')
            ->leftJoin('ovoc.step', 'ovocs')
            ->andWhere(
                $qb
                    ->expr()
                    ->andX(
                        'aut.id IN (:ids) AND a.published = 1',
                        $qb
                            ->expr()
                            ->andX(
                                $qb
                                    ->expr()
                                    ->orX(
                                        'oc.step = cs AND a.opinion IS NOT NULL AND o.published = 1 AND cs.isEnabled = 1',
                                        'ovoc.step = ovocs AND a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovocs.isEnabled = 1'
                                    )
                            )
                    )
            )
            ->setParameter('ids', $ids)
            ->groupBy('aut.id')
            ->getQuery()
            ->getArrayResult()
        ;
    }

    public function countByUsersIds(array $ids, ?User $viewer): array
    {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb = $qb
            ->select('aut.id as user_id, COUNT(a.id) AS totalCount')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('oc.step', 'step')
            ->leftJoin('step.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'pro')
            ->leftJoin('pro.restrictedViewerGroups', 'prvg')
            ->leftJoin('pro.authors', 'pr_au')
            ->leftJoin('a.author', 'aut')
            ->andWhere('o.published = true')
            ->andWhere('step.isEnabled = true')
            ->andWhere('a.trashedStatus <> :status OR a.trashedStatus IS NULL')
            ->andWhere('aut.id IN (:ids)')
            ->groupBy('aut.id')
            ->setParameter('status', Trashable::STATUS_INVISIBLE)
            ->setParameter('ids', $ids)
        ;

        $qb = $this->handleArgumentVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getArrayResult();
    }

    public function getRecentOrdered(?string $locale = null)
    {
        $locale = $this->getLocale(locale: $locale);
        $qb = $this->createQueryBuilder(alias: 'a')
            ->select(
                'a.id',
                'a.createdAt',
                'a.updatedAt',
                'aut.username as author',
                'utt.name as userType',
                'a.published as published',
                'a.trashedAt as trashed',
                'c.title as project'
            )
            ->leftJoin(join: 'a.author', alias: 'aut')
            ->leftJoin(join: 'aut.userType', alias: 'ut')
            ->leftJoin(join: 'a.opinion', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->where(predicates: 'utt.locale = :locale')
            ->setParameter(key: 'locale', value: $locale)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getArrayById(string $id)
    {
        $qb = $this->createQueryBuilder(alias: 'a')
            ->select(
                'a.id',
                'a.createdAt',
                'a.updatedAt',
                'aut.username as author',
                'a.published as published',
                'a.trashedAt as trashed',
                'a.body as body',
                'c.title as project'
            )
            ->leftJoin(join: 'a.author', alias: 'aut')
            ->leftJoin(join: 'a.opinion', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'cas')
            ->leftJoin(join: 'cas.project', alias: 'c')
            ->where(predicates: 'a.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult(hydrationMode: Query::HYDRATE_ARRAY);
    }

    public function getUnpublishedByContributionAndTypeAndAuthor(
        Argumentable $contribution,
        ?int $type,
        User $author
    ): array {
        $qb = $this->createQueryBuilder(alias: 'a')
            ->andWhere('a.published = false')
            ->andWhere('a.author = :author')
            ->setParameter(key: 'author', value: $author)
        ;
        if (null !== $type) {
            $qb->andWhere('a.type = :type')->setParameter(key: 'type', value: $type);
        }
        if ($contribution instanceof Opinion) {
            $qb->andWhere('a.opinion = :opinion')->setParameter(key: 'opinion', value: $contribution);
        }
        if ($contribution instanceof OpinionVersion) {
            $qb->andWhere('a.opinionVersion = :opinionVersion')->setParameter(
                key: 'opinionVersion',
                value: $contribution
            );
        }

        return $qb->getQuery()->getResult();
    }

    public function getByContributionAndType(
        Argumentable $contribution,
        ?int $type,
        ?int $limit,
        ?int $first,
        string $field,
        string $direction,
        bool $includeTrashed = false
    ): Paginator {
        $qb = $this->getByContributionQB(contribution: $contribution, includeTrashed: $includeTrashed);

        if (null !== $type) {
            $qb->andWhere('a.type = :type')->setParameter('type', $type);
        }

        if (ArgumentOrderField::PUBLISHED_AT === $field) {
            $qb->addOrderBy('a.createdAt', $direction);
        }

        if (ArgumentOrderField::VOTES === $field) {
            $qb->addOrderBy('a.votesCount', $direction);
        }

        if ($first) {
            $qb->setFirstResult($first);
        }

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        return new Paginator(query: $qb);
    }

    public function countByContributionAndType(
        Argumentable $contribution,
        ?int $type = null,
        bool $includeTrashed = false
    ): int {
        $qb = $this->getByContributionQB(contribution: $contribution, includeTrashed: $includeTrashed);
        $qb->select('COUNT(a.id)');

        if (null !== $type) {
            $qb->andWhere('a.type = :type')->setParameter('type', $type);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Get all trashed or unpublished arguments for project.
     */
    public function getTrashedByProject(Project $project)
    {
        return $this->createQueryBuilder(alias: 'a')
            ->addSelect('o', 'ov', 'v', 'aut', 'm', 'ovoc', 'ovo')
            ->leftJoin(join: 'a.votes', alias: 'v')
            ->leftJoin(join: 'a.author', alias: 'aut')
            ->leftJoin(join: 'aut.media', alias: 'm')
            ->leftJoin(join: 'a.opinion', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'a.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')
            ->leftJoin(join: 'oc.step', alias: 'os')
            ->leftJoin(join: 'ovoc.step', alias: 'ovos')
            ->leftJoin(join: 'ovos.projectAbstractStep', alias: 'ovopas')
            ->leftJoin(join: 'os.projectAbstractStep', alias: 'opas')
            ->andWhere('opas.project = :project OR ovopas.project = :project')
            ->andWhere('a.trashedAt IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'a.trashedAt', order: 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function countAllByAuthor(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'version');
        $qb->select(select: 'count(DISTINCT version)')
            ->andWhere('version.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByAuthor(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'version');
        $qb->andWhere('version.author = :author')->setParameter(key: 'author', value: $user);

        return $qb->getQuery()->getResult();
    }

    /**
     * Count all arguments by user by taking in account the viewer visibility.
     */
    public function countByUser(User $user, ?User $viewer = null): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select('COUNT(a) as TotalArguments')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('oc.step', 'step')
            ->leftJoin('step.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'pro')
            ->leftJoin('pro.restrictedViewerGroups', 'prvg')
            ->leftJoin('pro.authors', 'pr_au')
            ->andWhere('a.author = :author')
            ->andWhere('o.published = true')
            ->andWhere('step.isEnabled = true')
            ->andWhere('a.trashedStatus <> :status OR a.trashedStatus IS NULL')
            ->setParameter('status', Trashable::STATUS_INVISIBLE)
            ->setParameter('author', $user)
        ;

        $qb = $this->handleArgumentVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Count all arguments by user.
     */
    public function countAllByUser(User $user): int
    {
        $qb = $this->getIsEnabledQueryBuilder();

        $qb = $qb
            ->select('COUNT(a.id)')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->leftJoin('oc.step', 'cs')
            ->leftJoin('ovoc.step', 'ovocs')
            ->andWhere(
                $qb
                    ->expr()
                    ->andX(
                        'a.author = :u AND a.published = 1',
                        $qb
                            ->expr()
                            ->andX(
                                $qb
                                    ->expr()
                                    ->orX(
                                        'oc.step = cs AND a.opinion IS NOT NULL AND o.published = 1 AND cs.isEnabled = 1',
                                        'ovoc.step = ovocs AND a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovocs.isEnabled = 1'
                                    )
                            )
                    )
            )
            ->setParameter('u', $user)
            ->getQuery()
        ;

        return $qb->getSingleScalarResult() ?? 0;
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        return $this->getIsEnabledQueryBuilder()
            ->select('COUNT(DISTINCT a)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->andWhere('a.author = :author')
            ->andWhere('oc.step IN (:steps) OR ovoc.step IN (:steps)')
            ->setParameter(
                'steps',
                array_filter(array: $project->getRealSteps(), callback: fn ($step) => $step->isConsultationStep())
            )
            ->setParameter('author', $author)
            ->getQuery()
            ->useQueryCache(true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $author, ConsultationStep $step): int
    {
        return $this->getIsEnabledQueryBuilder()
            ->select('COUNT(DISTINCT a)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->andWhere('oc.step = :step OR ovoc.step = :step')
            ->andWhere('a.author = :author')
            ->setParameter('step', $step)
            ->setParameter('author', $author)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndConsultation(User $author, Consultation $consultation): int
    {
        return $this->getIsEnabledQueryBuilder()
            ->select('COUNT(DISTINCT a)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->andWhere('o.consultation = :consultation OR ovo.consultation = :consultation')
            ->andWhere('a.author = :author')
            ->setParameter('consultation', $consultation)
            ->setParameter('author', $author)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Get all arguments by user.
     */
    public function getByUser(
        User $user,
        ?User $viewer = null,
        int $first = 0,
        int $offset = 100
    ): array {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('oc.step', 'step')
            ->leftJoin('step.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'pro')
            ->leftJoin('pro.restrictedViewerGroups', 'prvg')
            ->leftJoin('pro.authors', 'pr_au')
            ->andWhere('a.author = :author')
            ->andWhere('a.trashedStatus <> :status OR a.trashedStatus IS NULL')
            ->setParameter('author', $user)
            ->setParameter('status', Trashable::STATUS_INVISIBLE)
            ->setMaxResults($offset)
            ->setFirstResult($first)
        ;

        $qb = $this->handleArgumentVisibility(qb: $qb, viewer: $viewer);

        return $qb->getQuery()->getResult();
    }

    public function countAgainstPublishedBetweenByOpinion(
        \DateTime $from,
        \DateTime $to,
        string $opinionId
    ): int {
        return $this->countPublishedBetweenByOpinion(
            from: $from,
            to: $to,
            opinionId: $opinionId,
            type: Argument::TYPE_AGAINST
        );
    }

    public function countForPublishedBetweenByOpinion(
        \DateTime $from,
        \DateTime $to,
        string $opinionId
    ): int {
        return $this->countPublishedBetweenByOpinion(from: $from, to: $to, opinionId: $opinionId, type: Argument::TYPE_FOR);
    }

    public function countPublishedArgumentsByStep(ConsultationStep $cs): int
    {
        $qb = $this->getIsEnabledQueryBuilder();

        return $qb
            ->select('count(DISTINCT a.id)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->andWhere('a.published = 1 AND a.trashedAt IS NULL')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        '(a.opinion IS NOT NULL AND o.published = 1 AND oc.step = :cs)',
                        '(a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovoc.step = :cs)'
                    )
            )
            ->setParameter('cs', $cs)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countPublishedArgumentsByConsultation(Consultation $consultation): int
    {
        $qb = $this->getIsEnabledQueryBuilder();

        return $qb
            ->select('count(DISTINCT a.id)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->andWhere('a.published = 1 AND a.trashedAt IS NULL')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        '(a.opinion IS NOT NULL AND o.published = 1 AND o.consultation = :consultation)',
                        '(a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovo.consultation = :consultation)'
                    )
            )
            ->setParameter('consultation', $consultation)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countTrashedArgumentsByStep(ConsultationStep $cs): int
    {
        $qb = $this->getIsEnabledQueryBuilder();

        return $qb
            ->select('count(DISTINCT a.id)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->andWhere('a.published = 1 AND a.trashedAt IS NOT NULL')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        '(a.opinion IS NOT NULL AND o.published = 1 AND oc.step = :cs)',
                        '(a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovoc.step = :cs)'
                    )
            )
            ->setParameter('cs', $cs)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countTrashedArgumentsByConsultation(Consultation $consultation): int
    {
        $qb = $this->getIsEnabledQueryBuilder();

        return $qb
            ->select('count(DISTINCT a.id)')
            ->leftJoin('a.opinion', 'o')
            ->leftJoin('a.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->andWhere('a.published = 1 AND a.trashedAt IS NOT NULL')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        '(a.opinion IS NOT NULL AND o.published = 1 AND o.consultation = :consultation)',
                        '(a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovo.consultation = :consultation)'
                    )
            )
            ->setParameter('consultation', $consultation)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function handleArgumentVisibility(QueryBuilder $qb, ?User $viewer = null): QueryBuilder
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

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'a');
        $qb->where(predicates: 'a.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    protected function getIsEnabledQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 'a')->andWhere('a.published = true');
    }

    protected function countPublishedBetweenByOpinion(
        \DateTime $from,
        \DateTime $to,
        string $opinionId,
        int $type
    ): int {
        $qb = $this->getIsEnabledQueryBuilder();
        $qb->select('COUNT(a.id)')
            ->andWhere($qb->expr()->between('a.publishedAt', ':from', ':to'))
            ->andWhere('a.opinion = :id')
            ->andWhere('a.type = :type')
            ->orderBy('a.publishedAt', 'DESC')
            ->setParameters([
                'from' => $from,
                'to' => $to,
                'id' => $opinionId,
                'type' => $type,
            ])
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function getByContributionQB(Argumentable $contribution, bool $includeTrashed = false)
    {
        $qb = $this->getIsEnabledQueryBuilder();
        if (!$includeTrashed) {
            $qb->andWhere('a.trashedAt IS NULL');
        }
        if ($contribution instanceof Opinion) {
            $qb->andWhere('a.opinion = :opinion')->setParameter('opinion', $contribution);
        }
        if ($contribution instanceof OpinionVersion) {
            $qb->andWhere('a.opinionVersion = :opinionVersion')->setParameter(
                'opinionVersion',
                $contribution
            );
        }

        return $qb;
    }
}
