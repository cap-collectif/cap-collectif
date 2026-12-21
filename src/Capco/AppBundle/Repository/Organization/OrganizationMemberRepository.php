<?php

namespace Capco\AppBundle\Repository\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|OrganizationMember find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|OrganizationMember findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method OrganizationMember[] findAll()
 *
 * @phpstan-method OrganizationMember[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationMemberRepository extends EntityRepository
{
    public function findPaginatedByOrganization(
        Organization $organization,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        return $this->createQueryBuilder(alias: 'o')
            ->leftJoin(join: 'o.user', alias: 'u')
            ->where(predicates: 'o.organization = :organization')
            ->orderBy(sort: 'u.username', order: 'ASC')
            ->addOrderBy(sort: 'o.id', order: 'ASC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->setParameter(key: 'organization', value: $organization)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOrganization(Organization $organization): int
    {
        return $this->createQueryBuilder(alias: 'o')
            ->select(select: 'COUNT(o.id)')
            ->where(predicates: 'o.organization = :organization')
            ->setParameter(key: 'organization', value: $organization)
            ->getQuery()
            ->getSingleScalarResult() ?? 0
        ;
    }
}
