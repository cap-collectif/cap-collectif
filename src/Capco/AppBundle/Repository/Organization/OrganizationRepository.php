<?php

namespace Capco\AppBundle\Repository\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationTranslation;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Enum\OrganizationAffiliation;
use Capco\AppBundle\Repository\SluggableRepositoryInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\Expr;

/**
 * @method null|Organization find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Organization findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Organization[] findAll()
 *
 * @phpstan-method Organization[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationRepository extends EntityRepository implements SluggableRepositoryInterface
{
    public function findOneBySlug(string $slug): ?Organization
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->innerJoin(
            join: OrganizationTranslation::class,
            alias: 'ot',
            conditionType: Expr\Join::WITH,
            condition: 'o.id = ot.translatable'
        )
            ->andWhere('ot.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findAuthorsByProjectId(string $projectId): array
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->innerJoin(join: ProjectAuthor::class, alias: 'pa', conditionType: Expr\Join::WITH, condition: 'o.id = pa.organization')
            ->where(predicates: 'pa.project = :id')
            ->setParameter(key: 'id', value: $projectId)
            ->orderBy(sort: 'o.createdAt')
            ->getQuery()
        ;

        return $qb->getResult();
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->addSelect(select: 'media')
            ->leftJoin(join: 'o.logo', alias: 'media')
            ->where(predicates: 'o.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findPaginated(
        ?int $limit,
        ?int $offset,
        ?string $search = null,
        array $affiliations = [],
        ?User $viewer = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->setFirstResult(firstResult: $offset ?? 0)
            ->setMaxResults(maxResults: $limit ?? 50)
            ->addOrderBy(sort: 'o.createdAt', order: 'DESC')
        ;
        if ($search) {
            $qb->innerJoin(
                join: OrganizationTranslation::class,
                alias: 'ot',
                conditionType: Expr\Join::WITH,
                condition: 'o.id = ot.translatable'
            );

            $qb->leftJoin(join: 'o.members', alias: 'm')->leftJoin(join: 'm.user', alias: 'u');

            $qb->andWhere('ot.title LIKE :title')
                ->orWhere('u.email LIKE :title')
                ->setParameter(key: 'title', value: "%{$search}%")
            ;
        }
        if ($affiliations && $viewer) {
            if (\in_array(needle: OrganizationAffiliation::USER, haystack: $affiliations)) {
                $qb->join(join: 'o.members', alias: 'm');
                $qb->andWhere('m.user = :viewer');
                $qb->setParameter(key: 'viewer', value: $viewer);
            } elseif (\in_array(needle: OrganizationAffiliation::ADMIN, haystack: $affiliations)) {
                $qb->join(join: 'o.members', alias: 'm');
                $qb->andWhere('m.user = :viewer');
                $qb->andWhere('m.role = "admin"');
                $qb->setParameter(key: 'viewer', value: $viewer);
            }
        }

        return $qb->getQuery()->getResult();
    }

    public function countDeletedOrganization(): int
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->select(select: 'COUNT(o.id)')
            ->where(predicates: 'o.deletedAt IS NOT NULL')
        ;

        return (int) $qb->getQuery()->getSingleScalarResult() ?? 0;
    }

    public function getBySlug(string $slug): ?Organization
    {
        $qb = $this->createQueryBuilder(alias: 'o')
            ->leftJoin(join: 'o.translations', alias: 'ot')
            ->andWhere('ot.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }
}
