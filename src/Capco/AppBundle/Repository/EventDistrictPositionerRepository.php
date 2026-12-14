<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Event;
use Doctrine\ORM\EntityRepository;

class EventDistrictPositionerRepository extends EntityRepository
{
    public function findByDistrict(GlobalDistrict $district, ?int $offset = null, ?int $limit = null)
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->where(predicates: 'e.district = :district')
            ->setParameter(key: 'district', value: $district)
        ;

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function getNextAvailablePosition(Event $event): int
    {
        $lastPositioner = $this->createQueryBuilder(alias: 'eventDistrictPositioner')
            ->leftJoin(join: 'eventDistrictPositioner.event', alias: 'event')
            ->where(predicates: 'event.id = :event')
            ->orderBy(sort: 'eventDistrictPositioner.position', order: 'DESC')
            ->setParameter(key: 'event', value: $event->getId())
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $lastPositioner ? $lastPositioner->getPosition() + 1 : 1;
    }
}
