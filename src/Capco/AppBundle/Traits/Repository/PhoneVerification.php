<?php

namespace Capco\AppBundle\Traits\Repository;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Interfaces\PhoneVerificationSmsInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantPhoneVerificationSms;
use Capco\AppBundle\Entity\UserPhoneVerificationSms;
use Capco\UserBundle\Entity\User;

trait PhoneVerification
{
    public function countApprovedSms(): int
    {
        return (int) $this->createQueryBuilder(alias: 's')
            ->select(select: 'COUNT(s.id)')
            ->where(predicates: 's.status = :status')
            ->setParameter(key: 'status', value: PhoneVerificationSmsInterface::APPROVED)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return array<ContributorInterface>
     */
    public function findSmsWithinOneMinuteRange(ContributorInterface $entity): array
    {
        $entityName = $this->getClassNameEntity(entity: $entity);

        $fromDate = (new \DateTime())->modify(modifier: '-1 minute')->format(format: 'Y-m-d H:i:s');
        $toDate = (new \DateTime())->format(format: 'Y-m-d H:i:s');

        $qb = $this->createQueryBuilder(alias: 's')
            ->andWhere("s.{$entityName} = :{$entityName}")
            ->andWhere('s.createdAt BETWEEN :fromDate AND :toDate')
            ->setParameters(parameters: [
                $entityName => $entity,
                'fromDate' => $fromDate,
                'toDate' => $toDate,
            ])
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @param Participant|User $entity
     *
     * @return null|ParticipantPhoneVerificationSms|UserPhoneVerificationSms
     */
    public function findMostRecentSms($entity)
    {
        $entityName = $this->getClassNameEntity(entity: $entity);

        $qb = $this->createQueryBuilder(alias: 's')
            ->where(predicates: "s.{$entityName} = :{$entityName}")
            ->orderBy(sort: 's.createdAt', order: 'DESC')
            ->setParameters(parameters: ["{$entityName}" => $entity])
        ;

        $results = $qb->getQuery()->getResult();

        return $results[0] ?? null;
    }

    /**
     * @return null|mixed|string
     */
    private function getClassNameEntity(ContributorInterface $entity)
    {
        $path = explode(separator: '\\', string: strtolower(string: $entity::class));

        return array_pop(array: $path);
    }
}
