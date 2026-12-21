<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\PostOrderField;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Security\Core\User\UserInterface;

class PostRepository extends EntityRepository
{
    private const ORDERS = [
        'UPDATED_AT' => 'updatedAt',
        'CREATED_AT' => 'createdAt',
        'PUBLISHED_AT' => 'publishedAt',
    ];

    public function getPublishedPostsByProposal(Proposal $proposal): array
    {
        return $this->createPublishedPostsByProposalQB(proposal: $proposal)
            ->addSelect('pa', 'm', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
            ->setParameter(key: 'id', value: $proposal->getId())
            ->getQuery()
            ->getResult()
        ;
    }

    public function getProposalBlogPostPublishedBetween(
        \DateTime $from,
        \DateTime $to,
        string $proposalId
    ): array {
        $query = $this->getIsPublishedQueryBuilder()
            ->leftJoin(join: 'p.proposals', alias: 'proposal')
            ->andWhere('proposal.id = :id')
            ->setParameter(key: 'id', value: $proposalId)
            ->addSelect('pa', 'm', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't')
        ;

        $query
            ->andWhere($query->expr()->between(val: 'p.publishedAt', x: ':from', y: ':to'))
            ->setParameter(key: 'from', value: $from)
            ->setParameter(key: 'to', value: $to)
        ;

        return $query->getQuery()->getResult();
    }

    public function getOrderedPublishedPostsByProposal(
        Proposal $proposal,
        ?int $limit,
        string $field,
        int $offset = 0,
        string $direction = 'ASC'
    ): Paginator {
        $query = $this->createPublishedPostsByProposalQB(proposal: $proposal)
            ->addSelect('pa', 'm', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->setParameter(key: 'id', value: $proposal->getId())
        ;

        if ('CREATED_AT' === $field) {
            $query->orderBy(sort: 'p.createdAt', order: $direction);
        }

        if ('UPDATED_AT' === $field) {
            $query->orderBy(sort: 'p.updatedAt', order: $direction);
        }

        if ('PUBLISHED_AT' === $field) {
            $query->orderBy(sort: 'p.publishedAt', order: $direction);
        }

        if ($limit) {
            $query->setMaxResults(maxResults: $limit);
            $query->setFirstResult(firstResult: $offset);
        }

        return new Paginator(query: $query);
    }

    public function countPublishedPostsByProposal(Proposal $proposal): int
    {
        return (int) $this->createPublishedPostsByProposalQB(proposal: $proposal)
            ->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getSearchResults(
        int $nbByPage = 8,
        int $page = 1,
        ?string $themeTranslationSlug = null,
        ?string $projectSlug = null,
        ?bool $displayedOnBlog = null,
        ?UserInterface $viewer = null
    ): Paginator {
        if ($page < 1) {
            throw new \InvalidArgumentException(message: sprintf('The argument "page" cannot be lower than 1 (current value: "%s")', $page));
        }

        $qb = $this->getIsPublishedQueryBuilder(alias: 'p')
            ->addSelect('pa', 'm', 't', 'project', 'proposal', 'crvg')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't', conditionType: 'WITH', condition: 't.isEnabled = true')
            ->leftJoin(join: 't.translations', alias: 'translation')
            ->leftJoin(join: 'p.projects', alias: 'project')
            ->leftJoin(join: 'project.authors', alias: 'projectAuthor')
            ->leftJoin(join: 'p.proposals', alias: 'proposal')
            ->leftJoin(join: 'project.restrictedViewerGroups', alias: 'crvg')
            ->orderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        if (!$viewer) {
            $qb->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb
                            ->expr()
                            ->eq(x: 'project.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC),
                        $qb->expr()->isNull(x: 'project')
                    )
            );
        }

        if ($viewer && !$viewer->isSuperAdmin()) {
            $qb->orWhere(
                $qb
                    ->expr()
                    ->orX(
                        x: $qb
                            ->expr()
                            ->eq(x: 'project.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC)
                    )
            );
            if (!empty($viewer->getUserGroupIds())) {
                $qb->orWhere($qb->expr()->in(x: 'crvg.id', y: $viewer->getUserGroupIds()));
                $qb->orWhere(
                    $qb->expr()->eq(x: 'project.visibility', y: ProjectVisibilityMode::VISIBILITY_CUSTOM)
                );
            }
            if ($viewer->isAdmin()) {
                $qb->orWhere(
                    $qb->expr()->eq(x: 'project.visibility', y: ProjectVisibilityMode::VISIBILITY_ADMIN)
                );
                $qb->orWhere(
                    $qb
                        ->expr()
                        ->andX(
                            $qb->expr()->in(x: 'projectAuthor.user', y: [$viewer->getId()]),
                            $qb
                                ->expr()
                                ->eq(x: 'project.visibility', y: ProjectVisibilityMode::VISIBILITY_ME)
                        )
                );
            }
        }

        if (null !== $displayedOnBlog) {
            $qb->andWhere('p.displayedOnBlog = :displayedOnBlog')->setParameter(
                key: ':displayedOnBlog',
                value: $displayedOnBlog
            );
        }

        if (null !== $themeTranslationSlug && Theme::FILTER_ALL !== $themeTranslationSlug) {
            $qb->andWhere('translation.slug = :theme')->setParameter(
                key: 'theme',
                value: $themeTranslationSlug
            );
        }

        if (null !== $projectSlug && Project::FILTER_ALL !== $projectSlug) {
            $qb->andWhere('project.slug = :project')->setParameter(key: 'project', value: $projectSlug);
        }

        $query = $qb->getQuery();

        if ($nbByPage > 0) {
            $query->setFirstResult(firstResult: ($page - 1) * $nbByPage)->setMaxResults(maxResults: $nbByPage);
        }

        return new Paginator(query: $query);
    }

    public function countSearchResults(?string $themeSlug = null, ?string $projectSlug = null): int
    {
        $qb = $this->getIsPublishedQueryBuilder(alias: 'p')->select(select: 'COUNT(p.id)');

        if (null !== $themeSlug && Theme::FILTER_ALL !== $themeSlug) {
            $qb->innerJoin(join: 'p.themes', alias: 't', conditionType: 'WITH', condition: 't.isEnabled = true')
                ->andWhere('t.slug = :theme')
                ->setParameter(key: 'theme', value: $themeSlug)
            ;
        }

        if (null !== $projectSlug && Project::FILTER_ALL !== $projectSlug) {
            $qb->innerJoin(join: 'p.projects', alias: 'c')
                ->andWhere('c.slug = :project')
                ->setParameter(key: 'project', value: $projectSlug)
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getLast(int $limit = 1, int $offset = 0): Paginator
    {
        $qb = $this->getIsPublishedQueryBuilder()
            ->addSelect('pa', 'm', 'c', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.projects', alias: 'c')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->andWhere('p.displayedOnBlog = true')
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        return new Paginator(query: $qb->getQuery(), fetchJoinCollection: true);
    }

    public function getLastPublishedByProject(string $projectSlug, int $limit = 1, int $offset = 0)
    {
        $qb = $this->getIsPublishedQueryBuilder()
            ->addSelect('pa', 'm', 'c', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.projects', alias: 'c')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->andWhere('c.slug = :project')
            ->setParameter(key: 'project', value: $projectSlug)
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        return $qb->getQuery()->execute();
    }

    public function countPublishedByProject(Project $project): int
    {
        $qb = $this->getIsPublishedQueryBuilder()
            ->select(select: 'COUNT(p.id)')
            ->andWhere(':project MEMBER OF p.projects')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getPublishedBySlug(string $slug): ?Post
    {
        $qb = $this->getIsPublishedQueryBuilder(alias: 'p')
            ->addSelect('pa', 'u', 'um', 'm', 'c', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'pa.author', alias: 'u')
            ->leftJoin(join: 'u.media', alias: 'um')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't', conditionType: 'WITH', condition: 't.isEnabled = true')
            ->leftJoin(join: 'p.projects', alias: 'c', conditionType: 'WITH', condition: 'c.visibility = :visibility')
            ->leftJoin(join: 'p.translations', alias: 'translations')
            ->andWhere('translations.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
            ->setParameter(key: 'visibility', value: ProjectVisibilityMode::VISIBILITY_PUBLIC)
            ->orderBy(sort: 'p.publishedAt', order: 'DESC')
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getRecentPosts(int $count = 5): array
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->addSelect('pa', 'm', 'c', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->leftJoin(join: 'p.projects', alias: 'c')
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'p.publishedAt', order: 'DESC')
            ->setMaxResults(maxResults: $count)
        ;

        return $qb->getQuery()->getResult();
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->addSelect('pa', 'm', 'projects', 't')
            ->leftJoin(join: 'p.authors', alias: 'pa')
            ->leftJoin(join: 'p.media', alias: 'm')
            ->leftJoin(join: 'p.projects', alias: 'projects')
            ->leftJoin(join: 'p.themes', alias: 't')
            ->where(predicates: 'p.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getByOwner(Owner $owner, int $offset, int $limit, array $options): array
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOwner(Owner $owner, array $options): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner, options: $options)
            ->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countPublicPosts(
        ?string $themeId = null,
        ?string $projectId = null,
    ): int {
        $qb = $this->getPublicPostsQueryBuilder(themeId: $themeId, projectId: $projectId);

        return (int) $qb->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @param array{field: string, direction: string} $orderBy
     *
     * @return Post[]
     */
    public function getPublicPosts(
        ?string $themeId = null,
        ?string $projectId = null,
        int $offset = 0,
        int $limit = 50,
        array $orderBy = ['field' => 'publishedAt', 'direction' => 'DESC'],
    ): array {
        $qb = $this->getPublicPostsQueryBuilder(themeId: $themeId, projectId: $projectId);

        if (
            [] !== $orderBy
            && \array_key_exists(key: 'field', array: $orderBy)
            && \array_key_exists(key: 'direction', array: $orderBy)
            && \array_key_exists(key: $orderBy['field'], array: PostOrderField::SORT_FIELD)
            && \array_key_exists(key: $orderBy['direction'], array: OrderDirection::SORT_DIRECTION)
        ) {
            $field = PostOrderField::SORT_FIELD[$orderBy['field']];
            $direction = OrderDirection::SORT_DIRECTION[$orderBy['direction']];
            $qb->orderBy(sort: "p.{$field}", order: $direction);
        }

        return $qb
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return iterable<Post>
     */
    public function findByProposal(Proposal $proposal): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->innerJoin(join: 'p.proposals', alias: 'proposal')
            ->where(predicates: 'proposal = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        $posts = $qb->getQuery()->getResult();

        foreach ($posts as $post) {
            yield $post;
        }
    }

    public function countByTheme(Theme $theme): int
    {
        return (int) $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(p.id)')
            ->innerJoin(join: 'p.themes', alias: 't')
            ->andWhere('t = :theme')
            ->setParameter(key: 'theme', value: $theme)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    protected function getIsPublishedQueryBuilder(string $alias = 'p'): QueryBuilder
    {
        return $this->createQueryBuilder(alias: $alias)
            ->andWhere($alias . '.isPublished = true')
            ->andWhere($alias . '.publishedAt <= :now')
            ->setParameter(key: 'now', value: new \DateTime())
        ;
    }

    private function getPublicPostsQueryBuilder(
        ?string $themeId = null,
        ?string $projectId = null
    ): QueryBuilder {
        $qb = $this->getIsPublishedQueryBuilder()
            ->andWhere('p.displayedOnBlog = true')
        ;

        if (null !== $themeId) {
            $qb->leftJoin(join: 'p.themes', alias: 't')
                ->andWhere('t.id = :themeId')
                ->setParameter(key: 'themeId', value: $themeId)
            ;
        }

        if (null !== $projectId) {
            $qb->leftJoin(join: 'p.projects', alias: 'c')
                ->andWhere('c.id = :projectId')
                ->setParameter(key: 'projectId', value: $projectId)
            ;
        }

        return $qb;
    }

    private function createPublishedPostsByProposalQB(Proposal $proposal): QueryBuilder
    {
        return $this->getIsPublishedQueryBuilder()
            ->leftJoin(join: 'p.proposals', alias: 'proposal')
            ->andWhere('proposal.id = :id')
            ->setParameter(key: 'id', value: $proposal->getId())
        ;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function getByOwnerQueryBuilder(Owner $owner, array $options): QueryBuilder
    {
        $ownerField = $owner instanceof User ? 'p.owner' : 'p.organizationOwner';

        $qb = $this->createQueryBuilder(alias: 'p')
            ->where(predicates: "{$ownerField} = :owner")
            ->setParameter(key: 'owner', value: $owner)
        ;

        if ($query = $options['query']) {
            $qb->join(join: 'p.translations', alias: 'pt');
            $qb->andWhere('pt.title LIKE :query');
            $qb->setParameter(key: 'query', value: "%{$query}%");
        }

        if ($options['hideUnpublishedPosts']) {
            $qb->andWhere('p.isPublished = true');
        }

        $orderByField = $options['orderByField'];
        $orderByDirection = $options['orderByDirection'];

        if ($orderByField && $orderByDirection) {
            $qb->orderBy(sort: 'p.' . self::ORDERS[$orderByField], order: $orderByDirection);
        }

        return $qb;
    }
}
