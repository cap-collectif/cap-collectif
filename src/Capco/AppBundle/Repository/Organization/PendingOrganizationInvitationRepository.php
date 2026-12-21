<?php

namespace Capco\AppBundle\Repository\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|PendingOrganizationInvitation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|PendingOrganizationInvitation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method PendingOrganizationInvitation[] findAll()
 *
 * @phpstan-method PendingOrganizationInvitation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class PendingOrganizationInvitationRepository extends EntityRepository
{
    public function findPaginatedByOrganization(
        Organization $organization,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        return $this->createQueryBuilder(alias: 'p')
            ->where(predicates: 'p.organization = :organization')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->setParameter(key: 'organization', value: $organization)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOrganization(Organization $organization): int
    {
        return $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(p.id)')
            ->where(predicates: 'p.organization = :organization')
            ->setParameter(key: 'organization', value: $organization)
            ->getQuery()
            ->getSingleScalarResult() ?? 0
        ;
    }

    public function countByEmail(string $email): int
    {
        return $this->createQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(p.id)')
            ->where(predicates: 'p.email = :email')
            ->setParameter(key: 'email', value: $email)
            ->getQuery()
            ->getSingleScalarResult() ?? 0
        ;
    }

    public function findOneByEmailOrUserAndOrganization(
        Organization $organization,
        ?User $user = null,
        ?string $email = null
    ): array {
        return $this->createQueryBuilder(alias: 'p')
            ->where(predicates: 'p.organization = :organization')
            ->andWhere('p.user = :user')
            ->orWhere('p.email = :email')
            ->setParameters(parameters: ['organization' => $organization, 'user' => $user, 'email' => $email])
            ->getQuery()
            ->getResult()
        ;
    }
}
