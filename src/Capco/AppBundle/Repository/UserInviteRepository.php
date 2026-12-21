<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\Enum\UserInviteStatus;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|UserInvite find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserInvite findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserInvite[] findAll()
 *
 * @phpstan-method UserInvite[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserInviteRepository extends EntityRepository
{
    /**
     * @return array{UserInvite}
     */
    public function findPaginated(?int $limit, ?int $offset, ?string $term, ?string $status): array
    {
        $qb = $this->getPaginated(limit: $limit, offset: $offset);
        $qb = $this->filterByStatus(qb: $qb, status: $status, term: $term);
        $qb->addOrderBy(sort: 'ui.createdAt', order: 'DESC');

        return $qb->getQuery()->getResult();
    }

    public function getInvitationsCount(?string $status): array
    {
        $qb = $this->createQueryBuilder(alias: 'ui');
        $qb->select(select: $qb->expr()->count(x: 'ui'));
        $qb = $this->filterByStatus(qb: $qb, status: $status);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array{string}
     */
    public function findAllEmails(): array
    {
        $results = $this->createQueryBuilder(alias: 'ui')
            ->select(select: 'ui.email')
            ->getQuery()
            ->getArrayResult()
        ;

        $mappedResults = [];

        foreach ($results as $key => $row) {
            $mappedResults[$key] = $row['email'];
        }

        return $mappedResults;
    }

    public function getNotExpiredInvitationsByStatus(
        ?string $status = UserInviteEmailMessage::WAITING_SENDING
    ): array {
        $qb = $this->createQueryBuilder(alias: 'ui');
        $qb->leftJoin(
            join: 'ui.emailMessages',
            alias: 'em',
            conditionType: Join::WITH,
            condition: 'em = FIRST(SELECT uiem FROM CapcoAppBundle:UserInviteEmailMessage uiem WHERE uiem.invitation = ui.id ORDER BY uiem.createdAt DESC)'
        )
            ->andWhere(
                $qb
                    ->expr()
                    ->andX(
                        $qb->expr()->gt(x: 'ui.expiresAt', y: ':now'),
                        $qb->expr()->isNotNull(x: 'em.mailerId'),
                        $qb->expr()->eq(x: 'em.internalStatus', y: ':status')
                    )
            )
            ->setParameters(parameters: [
                ':now' => new \DateTimeImmutable(),
                ':status' => $status,
            ])
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return UserInvite[]
     */
    public function findByEmails(array $emails): array
    {
        return $this->createQueryBuilder(alias: 'ui')
            ->andWhere('ui.email IN (:emails)')
            ->addOrderBy(sort: 'ui.createdAt')
            ->setParameter(key: 'emails', value: $emails)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findOneByToken(string $token): ?UserInvite
    {
        return $this->createQueryBuilder(alias: 'ui')
            ->andWhere('ui.token = :token')
            ->setParameters(parameters: ['token' => $token])
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findOneByEmailAndNotExpired(string $email): ?UserInvite
    {
        return $this->createQueryBuilder(alias: 'ui')
            ->andWhere('ui.email = :email')
            ->andWhere('ui.expiresAt > :now')
            ->setParameters(parameters: [
                'now' => new \DateTimeImmutable(),
                'email' => $email,
            ])
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findOneByTokenNotExpiredAndEmail(string $token, string $email): ?UserInvite
    {
        return $this->createQueryBuilder(alias: 'ui')
            ->andWhere('ui.token = :token')
            ->andWhere('ui.email = :email')
            ->andWhere('ui.expiresAt > :now')
            ->setParameters(parameters: [
                'token' => $token,
                'now' => new \DateTimeImmutable(),
                'email' => $email,
            ])
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getPendingInvitations(?int $limit, ?int $offset, Group $group): array
    {
        $qb = $this->getPaginated(limit: $limit, offset: $offset);
        $qb = $this->filterByStatus(qb: $qb, status: UserInviteStatus::PENDING);

        return $qb
            ->innerJoin(join: 'ui.groups', alias: 'g')
            ->andWhere('g = :group')
            ->setParameter(key: 'group', value: $group)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getExpiredInvitationByEmails(array $emails): array
    {
        $qb = $this->createQueryBuilder(alias: 'ui');
        $qb->andWhere(
            $qb
                ->expr()
                ->andX(
                    $qb->expr()->in(x: 'ui.email', y: ':emails'),
                    $qb->expr()->lte(x: 'ui.expiresAt', y: ':now')
                )
        )->setParameters(parameters: [
            ':emails' => $emails,
            ':now' => new \DateTimeImmutable(),
        ]);

        return $qb->getQuery()->getResult();
    }

    private function filterByStatus(
        QueryBuilder $qb,
        ?string $status = null,
        ?string $term = null
    ): QueryBuilder {
        // We need to get the internal status value from the last UserInviteEmailMessage related to each UserInvite.
        // LIMIT 1 is set by default.
        if ($status) {
            $qb->leftJoin(
                join: 'ui.emailMessages',
                alias: 'em',
                conditionType: Join::WITH,
                condition: 'em = FIRST(SELECT uiem FROM CapcoAppBundle:UserInviteEmailMessage uiem WHERE uiem.invitation = ui.id ORDER BY uiem.createdAt DESC)'
            );
        }

        if (null !== $term) {
            $qb->leftJoin(join: 'ui.groups', alias: 'uig');
            $qb->where(
                predicates: $qb
                    ->expr()
                    ->orX(
                        $qb->expr()->like(x: 'ui.email', y: $qb->expr()->literal(literal: '%' . $term . '%')),
                        $qb->expr()->like(x: 'uig.title', y: $qb->expr()->literal(literal: '%' . $term . '%'))
                    )
            );
        }

        if (UserInviteStatus::EXPIRED === $status) {
            $qb->andWhere(
                $qb
                    ->expr()
                    ->lt(
                        x: 'ui.expiresAt',
                        y: $qb->expr()->literal(literal: (new \DateTimeImmutable())->format(format: 'Y/m/d H:i:s'))
                    )
            );
            $qb->leftJoin(join: 'CapcoUserBundle:User', alias: 'u', conditionType: Join::WITH, condition: 'u.email = ui.email')->andWhere(
                'u.email IS NULL'
            );
        }

        if (UserInviteStatus::FAILED === $status) {
            $qb->andWhere($qb->expr()->eq(x: 'em.internalStatus', y: ':failed'))->setParameter(
                key: ':failed',
                value: UserInviteEmailMessage::SEND_FAILURE
            );
        }

        if (UserInviteStatus::PENDING === $status) {
            $qb->leftJoin(join: 'CapcoUserBundle:User', alias: 'u', conditionType: Join::WITH, condition: 'u.email = ui.email');
            $qb->andWhere($qb->expr()->isNull(x: 'u'));
            $qb->andWhere(
                $qb
                    ->expr()
                    ->andX(
                        $qb
                            ->expr()
                            ->orX(
                                $qb->expr()->eq(x: 'em.internalStatus', y: ':waiting_sending'),
                                $qb->expr()->eq(x: 'em.internalStatus', y: ':sent')
                            ),
                        $qb
                            ->expr()
                            ->gt(
                                x: 'ui.expiresAt',
                                y: $qb
                                    ->expr()
                                    ->literal(literal: (new \DateTimeImmutable())->format(format: 'Y/m/d H:i:s'))
                            )
                    )
            )
                ->setParameter(key: ':waiting_sending', value: UserInviteEmailMessage::WAITING_SENDING)
                ->setParameter(key: ':sent', value: UserInviteEmailMessage::SENT)
            ;
        }

        if (UserInviteStatus::ACCEPTED === $status) {
            $qb->innerJoin(join: 'CapcoUserBundle:User', alias: 'u', conditionType: Join::WITH, condition: 'u.email = ui.email');
        }

        return $qb;
    }

    private function getPaginated(?int $limit, ?int $offset): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'ui')->setFirstResult(firstResult: $offset ?? 0);
        if (0 !== $limit) {
            $qb->setMaxResults(maxResults: $limit ?? 50);
        }

        return $qb;
    }
}
