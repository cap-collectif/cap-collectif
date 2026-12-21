<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Enum\EmailingCampaignAffiliation;
use Capco\AppBundle\Enum\EmailingCampaignStatus;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|EmailingCampaign find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|EmailingCampaign findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method EmailingCampaign[] findAll()
 *
 * @phpstan-method EmailingCampaign[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class EmailingCampaignRepository extends EntityRepository
{
    private const ORDERS = [
        'SEND_AT' => 'sendAt',
    ];

    public function search(
        int $offset,
        int $limit,
        ?string $status,
        ?string $orderByField,
        ?string $orderByDirection,
        ?string $search,
        array $affiliations = [],
        ?User $user = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'ec');
        $qb->leftJoin(join: 'ec.mailingList', alias: 'ml')->select('ec', 'ml');
        if ($status) {
            $qb->where(predicates: 'ec.status = :status')->setParameter(key: 'status', value: $status);
        } else {
            $qb->where(predicates: 'ec.status != :status')->setParameter(key: 'status', value: 'ARCHIVED');
        }
        if ($search) {
            $qb->andWhere('ec.name LIKE :name')->setParameter(key: 'name', value: "%{$search}%");
        }
        if ($orderByField && $orderByDirection) {
            $qb->orderBy(sort: 'ec.' . self::ORDERS[$orderByField], order: $orderByDirection);
        }
        if (
            $affiliations
            && \in_array(needle: EmailingCampaignAffiliation::OWNER, haystack: $affiliations)
            && $user
        ) {
            $qb->andWhere('ec.owner = :user')->setParameter(key: 'user', value: $user);
        }

        return $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getResult()
        ;
    }

    /**
     * @return array<int, EmailingCampaign>
     */
    public function findPlannedOrSending(\DateTimeInterface $sendAt): array
    {
        return $this->createQueryBuilder(alias: 'ec')
            ->where(predicates: 'ec.status in (:statuses)')
            ->andWhere('ec.sendAt < :sendAt')
            ->setParameter(key: 'statuses', value: [
                EmailingCampaignStatus::PLANNED,
                EmailingCampaignStatus::SENDING,
            ])
            ->setParameter(key: 'sendAt', value: $sendAt)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countEmailingCampaignUsingGroup(Group $group): int
    {
        return (int) $this->createQueryBuilder(alias: 'ec')
            ->select(select: 'COUNT(ec.id)')
            ->andWhere('ec.emailingGroup = :group')
            ->setParameter(key: 'group', value: $group)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function findByOwner(
        Owner $owner,
        int $offset,
        int $limit,
        ?string $status,
        ?string $orderByField,
        ?string $orderByDirection,
        ?string $search
    ): array {
        $qb = $this->getByOwnerQueryBuilder(owner: $owner);
        $qb->leftJoin(join: 'ec.mailingList', alias: 'ml')->select('ec', 'ml');
        if ($status) {
            $qb->andWhere('ec.status = :status')->setParameter(key: 'status', value: $status);
        } else {
            $qb->andWhere('ec.status != :status')->setParameter(key: 'status', value: 'ARCHIVED');
        }
        if ($search) {
            $qb->andWhere('ec.name LIKE :name')->setParameter(key: 'name', value: "%{$search}%");
        }
        if ($orderByField && $orderByDirection) {
            $qb->orderBy(sort: 'ec.' . self::ORDERS[$orderByField], order: $orderByDirection);
        }

        return $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getResult()
        ;
    }

    public function countByOwner(Owner $owner, ?string $status = null): int
    {
        $qb = $this->getByOwnerQueryBuilder(owner: $owner)->select(select: 'count(ec.id)');

        if ($status) {
            $qb->andWhere('ec.status = :status')->setParameter(key: 'status', value: $status);
        } else {
            $qb->andWhere('ec.status != :status')->setParameter(key: 'status', value: 'ARCHIVED');
        }

        return $qb->getQuery()->getSingleScalarResult();
    }

    private function getByOwnerQueryBuilder(Owner $owner): QueryBuilder
    {
        $ownerField = $owner instanceof User ? 'ec.owner' : 'ec.organizationOwner';

        return $this->createQueryBuilder(alias: 'ec')
            ->where(predicates: "{$ownerField} = :owner")
            ->setParameter(key: 'owner', value: $owner)
        ;
    }
}
