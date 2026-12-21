<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\SourceOrderField;
use Capco\AppBundle\Model\Sourceable;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\AppBundle\Traits\LocaleRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class SourceRepository extends EntityRepository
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
        $qb = $this->createQueryBuilder(alias: 's')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;
        if (SourceOrderField::CREATED_AT === $field) {
            $qb->addOrderBy(sort: 's.createdAt', order: $direction);
        }
        if (SourceOrderField::UPDATED_AT === $field) {
            $qb->addOrderBy(sort: 's.updatedAt', order: $direction);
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
    public function getTotalSourcesBySearchQuery(
        ?string $search = null
    ): int {
        $qb = $this->createQueryBuilder(alias: 's');
        if ($search) {
            $this->searchByBodyOrAuthorUsername(qb: $qb, search: $search, alias: 's');
        }
        $qb->select(select: 'COUNT(s.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getRecentOrdered(?string $locale = null)
    {
        $locale = $this->getLocale(locale: $locale);
        $qb = $this->createQueryBuilder(alias: 's')
            ->select(
                's.id',
                's.title',
                's.createdAt',
                's.updatedAt',
                'a.username as author',
                'utt.name as userType',
                's.published as published',
                's.trashedAt as trashed'
            )
            ->leftJoin(join: 's.author', alias: 'a')
            ->leftJoin(join: 'a.userType', alias: 'ut')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->where(predicates: 'utt.locale = :locale')
            ->setParameter(key: 'locale', value: $locale)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getByContributionQB(Sourceable $sourceable)
    {
        $qb = $this->getPublishedQueryBuilder();

        if ($sourceable instanceof Opinion) {
            $qb->andWhere('s.opinion = :opinion')->setParameter('opinion', $sourceable->getId());
        }
        if ($sourceable instanceof OpinionVersion) {
            $qb->andWhere('s.opinionVersion = :version')->setParameter(
                'version',
                $sourceable->getId()
            );
        }

        return $qb;
    }

    public function countByContribution(Sourceable $sourceable): int
    {
        $qb = $this->getByContributionQB(sourceable: $sourceable);
        $qb->select('COUNT(s.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getUnpublishedByContributionAndAuthor(
        Sourceable $sourceable,
        User $author
    ): array {
        $qb = $this->createQueryBuilder(alias: 's')
            ->andWhere('s.published = false')
            ->andWhere('s.author = :author')
            ->setParameter(key: 'author', value: $author)
        ;
        if ($sourceable instanceof Opinion) {
            $qb->andWhere('s.opinion = :opinion')->setParameter(key: 'opinion', value: $sourceable);
        }
        if ($sourceable instanceof OpinionVersion) {
            $qb->andWhere('s.opinionVersion = :version')->setParameter(key: 'version', value: $sourceable);
        }

        return $qb->getQuery()->getResult();
    }

    public function getByContribution(
        Sourceable $sourceable,
        ?int $limit,
        ?int $first,
        string $field,
        string $direction
    ): Paginator {
        $qb = $this->getByContributionQB(sourceable: $sourceable);

        if (SourceOrderField::PUBLISHED_AT === $field) {
            $qb->addOrderBy('s.createdAt', $direction);
        }

        if (SourceOrderField::VOTES === $field) {
            $qb->addOrderBy('s.votesCount', $direction);
        }

        $qb->setFirstResult($first)->setMaxResults($limit);

        return new Paginator(query: $qb);
    }

    public function getArrayById(string $id)
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->select(
                's.id',
                's.title',
                's.createdAt',
                's.updatedAt',
                'a.username as author',
                's.published as published',
                's.trashedAt as trashed',
                's.body as body'
            )
            ->leftJoin(join: 's.author', alias: 'a')
            ->where(predicates: 's.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult(hydrationMode: Query::HYDRATE_ARRAY);
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        $qb = $this->getPublishedQueryBuilder()
            ->select('COUNT(DISTINCT s)')
            ->leftJoin('s.opinion', 'o')
            ->leftJoin('s.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('oc.step', 'ostep')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->leftJoin('ovoc.step', 'ovostep')
            ->leftJoin('ostep.projectAbstractStep', 'opas')
            ->leftJoin('ovostep.projectAbstractStep', 'ovopas')
            ->andWhere('opas.project = :project OR ovopas.project = :project')
            ->andWhere('s.author = :author')
            ->setParameter('project', $project)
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
        $qb = $this->getPublishedQueryBuilder()
            ->select('COUNT(DISTINCT s)')
            ->leftJoin('s.opinionVersion', 'ov')
            ->leftJoin('s.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('ov.parent', 'ovo')
            ->leftJoin('ovo.consultation', 'ovoc')
            ->andWhere('oc.step = :step OR ovoc.step = :step')
            ->andWhere('s.author = :author')
            ->setParameter('step', $step)
            ->setParameter('author', $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countByAuthorAndConsultation(User $author, Consultation $consultation): int
    {
        $qb = $this->getPublishedQueryBuilder()
            ->select('COUNT(DISTINCT s)')
            ->leftJoin('s.opinion', 'o')
            ->leftJoin('s.opinionVersion', 'ov')
            ->leftJoin('ov.parent', 'ovo')
            ->andWhere('o.consultation = :consultation OR ovo.consultation = :consultation')
            ->andWhere('s.author = :author')
            ->setParameter('consultation', $consultation)
            ->setParameter('author', $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countAllByAuthor(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 's');
        $qb->select(select: 'count(DISTINCT s)')
            ->andWhere('s.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByAuthor(User $user, ?int $limit = null, ?int $offset = null): array
    {
        $qb = $this->createQueryBuilder(alias: 's');
        $qb->andWhere('s.author = :author');
        $qb->setParameter(key: 'author', value: $user);

        if ($limit && $offset) {
            $qb->setMaxResults(maxResults: $limit)->setFirstResult(firstResult: $offset);
        }

        return $qb->getQuery()->getResult();
    }

    public function getSourcesByAuthorViewerCanSee(
        User $viewer,
        User $user,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $qb = $this->createSourcesByAuthorViewerCanSeeQuery(viewer: $viewer, author: $user)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countSourcesByAuthorViewerCanSee(User $viewer, User $user): int
    {
        $qb = $this->createSourcesByAuthorViewerCanSeeQuery(viewer: $viewer, author: $user);
        $qb->select(select: 'COUNT(DISTINCT s.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getPublicSourcesByAuthor(User $author, int $offset, int $limit): array
    {
        $qb = $this->createPublicSourcesByAuthorQuery(author: $author);
        $qb->setMaxResults(maxResults: $limit)->setFirstResult(firstResult: $offset);

        return $qb->getQuery()->getResult();
    }

    public function createPublicSourcesByAuthorQuery(User $author): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 's');
        $qb->leftJoin(join: 's.opinion', alias: 'o')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')

            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')

            ->leftJoin(join: 'oc.step', alias: 'ostep')
            ->leftJoin(join: 'ovoc.step', alias: 'ovostep')

            ->leftJoin(join: 'ostep.projectAbstractStep', alias: 'opas')
            ->leftJoin(join: 'ovostep.projectAbstractStep', alias: 'ovopas')

            ->leftJoin(join: 'opas.project', alias: 'pro')
            ->leftJoin(join: 'ovopas.project', alias: 'pro2')

            ->andWhere('s.author = :author')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb->expr()->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC),
                        $qb->expr()->eq(x: 'pro2.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC)
                    )
            )
            ->setParameter(key: ':author', value: $author)
        ;

        return $qb;
    }

    public function countPublicSourcesByAuthor(User $author): int
    {
        $qb = $this->createPublicSourcesByAuthorQuery(author: $author);
        $qb->select(select: 'COUNT(DISTINCT s.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Get sources by user.
     */
    public function getByUser(mixed $user)
    {
        $qb = $this->getPublishedQueryBuilder()
            ->addSelect('ca', 'o', 'oc', 'cs', 'cas', 'c', 'aut', 'm', 'media')
            ->leftJoin('s.category', 'ca')
            ->leftJoin('s.media', 'media')
            ->leftJoin('s.opinion', 'o')
            ->leftJoin('o.consultation', 'oc')
            ->leftJoin('oc.step', 'cs')
            ->leftJoin('cs.projectAbstractStep', 'cas')
            ->leftJoin('cas.project', 'c')
            ->leftJoin('s.author', 'aut')
            ->leftJoin('aut.media', 'm')
            ->andWhere('s.author = :author')
            ->andWhere('o.published = true')
            ->andWhere('cs.isEnabled = true')
            ->setParameter('author', $user)
            ->orderBy('s.createdAt', 'DESC')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * Get all trashed or unpublished sources for project.
     */
    public function getTrashedByProject(Project $project)
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->addSelect('ca', 'o', 'aut', 'm', 'media')
            ->leftJoin(join: 's.category', alias: 'ca')
            ->leftJoin(join: 's.media', alias: 'media')
            ->leftJoin(join: 's.author', alias: 'aut')
            ->leftJoin(join: 'aut.media', alias: 'm')
            ->leftJoin(join: 's.opinion', alias: 'o')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')
            ->leftJoin(join: 'ovoc.step', alias: 'ovostep')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'oc.step', alias: 'ostep')
            ->leftJoin(join: 'ostep.projectAbstractStep', alias: 'opas')
            ->leftJoin(join: 'ovostep.projectAbstractStep', alias: 'ovopas')
            ->andWhere('opas.project = :project OR ovopas.project = :project')
            ->andWhere('s.trashedAt IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 's.trashedAt', order: 'DESC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function countPublishedSourcesByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 's');
        $query
            ->select(select: 'count(DISTINCT s.id)')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 's.opinion', alias: 'o')

            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')

            ->leftJoin(join: 'oc.step', alias: 'ostep')
            ->leftJoin(join: 'ovoc.step', alias: 'ovostep')

            ->andWhere('s.published = 1')
            ->andWhere('s.trashedAt IS NULL')
            ->andWhere(
                $query
                    ->expr()
                    ->orX(
                        's.opinion IS NOT NULL AND o.published = 1 AND oc.step = :cs',
                        's.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovoc.step = :cs'
                    )
            )
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    /**
     * @return int
     */
    public function countPublishedSourcesByConsultation(Consultation $consultation)
    {
        $query = $this->createQueryBuilder(alias: 's');
        $query
            ->select(select: 'count(DISTINCT s.id)')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 's.opinion', alias: 'o')
            ->andWhere('s.published = 1')
            ->andWhere('s.trashedAt IS NULL')
            ->andWhere(
                $query
                    ->expr()
                    ->orX(
                        's.opinion IS NOT NULL AND o.published = 1 AND o.consultation = :consultation',
                        's.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovo.consultation = :consultation'
                    )
            )
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedSourcesByStep(ConsultationStep $cs): int
    {
        $query = $this->createQueryBuilder(alias: 's');
        $query
            ->select(select: 'count(DISTINCT s.id)')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')
            ->leftJoin(join: 's.opinion', alias: 'o')
            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->andWhere('s.published = 1')
            ->andWhere('s.trashedAt IS NOT NULL')
            ->andWhere(
                $query
                    ->expr()
                    ->orX(
                        's.opinion IS NOT NULL AND o.published = 1 AND oc.step = :cs',
                        's.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovoc.step = :cs'
                    )
            )
            ->setParameter(key: 'cs', value: $cs)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countTrashedSourcesByConsultation(Consultation $consultation): int
    {
        $query = $this->createQueryBuilder(alias: 's');
        $query
            ->select(select: 'count(DISTINCT s.id)')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')
            ->leftJoin(join: 's.opinion', alias: 'o')
            ->andWhere('s.published = 1')
            ->andWhere('s.trashedAt IS NOT NULL')
            ->andWhere(
                $query
                    ->expr()
                    ->orX(
                        's.opinion IS NOT NULL AND o.published = 1 AND o.consultation = :consultation',
                        's.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovo.consultation = :consultation'
                    )
            )
            ->setParameter(key: 'consultation', value: $consultation)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'a');
        $qb->where(predicates: 'a.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    protected function getPublishedQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 's')->andWhere('s.published = true');
    }

    private function createSourcesByAuthorViewerCanSeeQuery(
        User $viewer,
        User $author
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 's');

        $qb->leftJoin(join: 's.opinion', alias: 'o')
            ->leftJoin(join: 's.opinionVersion', alias: 'ov')
            ->leftJoin(join: 'ov.parent', alias: 'ovo')

            ->leftJoin(join: 'o.consultation', alias: 'oc')
            ->leftJoin(join: 'ovo.consultation', alias: 'ovoc')

            ->leftJoin(join: 'oc.step', alias: 'ostep')
            ->leftJoin(join: 'ovoc.step', alias: 'ovostep')

            ->leftJoin(join: 'ostep.projectAbstractStep', alias: 'opas')
            ->leftJoin(join: 'ovostep.projectAbstractStep', alias: 'ovopas')

            ->leftJoin(join: 'opas.project', alias: 'pro')
            ->leftJoin(join: 'ovopas.project', alias: 'pro2')

            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->leftJoin(join: 'pro2.restrictedViewerGroups', alias: 'prvg2')

            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->leftJoin(join: 'pro2.authors', alias: 'pr_au2')
            ->andWhere('s.author = :author')
        ;
        if (!$viewer->isSuperAdmin()) {
            $this->getContributionsViewerCanSee(qb: $qb, viewer: $viewer);

            $visibility = [];
            $visibility[] = ProjectVisibilityMode::VISIBILITY_PUBLIC;
            if ($viewer->isAdmin()) {
                $visibility[] = ProjectVisibilityMode::VISIBILITY_ADMIN;
            }

            $qb = $qb->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb
                            ->expr()
                            ->orX(
                                $qb
                                    ->expr()
                                    ->eq(
                                        x: 'pro2.visibility',
                                        y: ProjectVisibilityMode::VISIBILITY_PUBLIC
                                    ),
                                $qb->expr()->eq(x: ':viewer', y: 'pr_au.user')
                            ),
                        $qb
                            ->expr()
                            ->andX(
                                $qb
                                    ->expr()
                                    ->eq(
                                        x: 'pro2.visibility',
                                        y: ProjectVisibilityMode::VISIBILITY_CUSTOM
                                    ),
                                $qb->expr()->in(x: 'prvg2.id', y: ':prvgId')
                            ),
                        $qb
                            ->expr()
                            ->andX(
                                $qb->expr()->in(x: 'pro2.visibility', y: ':visibility'),
                                $qb
                                    ->expr()
                                    ->lt(
                                        x: 'pro2.visibility',
                                        y: ProjectVisibilityMode::VISIBILITY_CUSTOM
                                    )
                            )
                    )
            );

            $qb->setParameters(parameters: [
                ':viewer' => $viewer,
                ':author' => $author,
                ':visibility' => $visibility,
                ':prvgId' => $viewer->getUserGroupIds(),
            ]);
        } else {
            $qb->setParameter(key: ':author', value: $author);
        }

        return $qb;
    }
}
