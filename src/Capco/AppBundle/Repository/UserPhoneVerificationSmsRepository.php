<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\UserPhoneVerificationSms;
use Capco\AppBundle\Traits\Repository\PhoneVerification;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|UserPhoneVerificationSms find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserPhoneVerificationSms findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserPhoneVerificationSms[] findAll()
 *
 * @phpstan-method UserPhoneVerificationSms[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserPhoneVerificationSmsRepository extends EntityRepository
{
    use PhoneVerification;

    public function findLastByCreatedAtAndParticipant(User $user): ?UserPhoneVerificationSms
    {
        return $this->createQueryBuilder(alias: 'p')
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
            ->where(predicates: 'p.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
}
