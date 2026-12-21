<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Enum\MailingListAffiliation;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|MailingList find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|MailingList findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method MailingList[] findAll()
 *
 * @phpstan-method MailingList[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class MailingListRepository extends EntityRepository
{
    public function findPaginated(
        ?int $limit,
        ?int $offset,
        ?string $search,
        array $affiliations = [],
        ?User $user = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'ml')
            ->setFirstResult(firstResult: $offset ?? 0)
            ->setMaxResults(maxResults: $limit ?? 50)
            ->addOrderBy(sort: 'ml.createdAt', order: 'DESC')
        ;
        if ($search) {
            $qb->andWhere('ml.name LIKE :name')->setParameter(key: 'name', value: "%{$search}%");
        }
        if ($affiliations && \in_array(needle: MailingListAffiliation::OWNER, haystack: $affiliations) && $user) {
            $qb->join(join: 'ml.owner', alias: 'o');
            $qb->andWhere('ml.owner = :user');
            $qb->setParameter(key: 'user', value: $user);
        }

        return $qb->getQuery()->getResult();
    }

    public function findPaginatedByOwner(
        Owner $owner,
        ?int $limit,
        ?int $offset,
        ?string $search
    ): array {
        $qb = $this->getByOwnerQueryBuilder(owner: $owner)
            ->setFirstResult(firstResult: $offset ?? 0)
            ->setMaxResults(maxResults: $limit ?? 50)
            ->addOrderBy(sort: 'ml.createdAt', order: 'DESC')
        ;

        if ($search) {
            $qb->andWhere('ml.name LIKE :name')->setParameter(key: 'name', value: "%{$search}%");
        }

        return $qb->getQuery()->getResult();
    }

    public function countByOwner(Owner $owner): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner)
            ->select(select: 'count(ml.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    private function getByOwnerQueryBuilder(Owner $owner): QueryBuilder
    {
        $ownerField = $owner instanceof User ? 'ml.owner' : 'ml.organizationOwner';

        return $this->createQueryBuilder(alias: 'ml')
            ->where(predicates: "{$ownerField} = :owner")
            ->setParameter(key: 'owner', value: $owner)
        ;
    }
}
