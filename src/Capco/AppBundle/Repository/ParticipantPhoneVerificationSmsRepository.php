<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantPhoneVerificationSms;
use Capco\AppBundle\Traits\Repository\PhoneVerification;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;

/**
 * @extends EntityRepository<ParticipantPhoneVerificationSmsRepository>
 *
 * @method null|ParticipantPhoneVerificationSms find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ParticipantPhoneVerificationSms findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ParticipantPhoneVerificationSms[] findAll()
 *
 * @phpstan-method ParticipantPhoneVerificationSms[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ParticipantPhoneVerificationSmsRepository extends EntityRepository
{
    use PhoneVerification;

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(ParticipantPhoneVerificationSms $entity, bool $flush = true): void
    {
        $this->_em->persist(entity: $entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(ParticipantPhoneVerificationSms $entity, bool $flush = true): void
    {
        $this->_em->remove(entity: $entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findLastByCreatedAtAndParticipant(Participant $participant): ?ParticipantPhoneVerificationSms
    {
        return $this->createQueryBuilder(alias: 'p')
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
            ->where(predicates: 'p.participant = :participant')
            ->setParameter(key: 'participant', value: $participant)
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
}
