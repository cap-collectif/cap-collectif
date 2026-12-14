<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventRegistration;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class EventRegistrationRepository extends EntityRepository
{
    public function countAllParticipantsInEvent(Event $event): int
    {
        $qb = $this->createQueryBuilder(alias: 'registration');

        return $qb
            ->select(select: 'COUNT(registration.id)')
            ->andWhere('registration.confirmed = true')
            ->andWhere('registration.event = :event')
            ->setParameter(key: 'event', value: $event)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getParticipantsInEvent(
        Event $event,
        int $limit = 50,
        int $offset = 0
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'registration');

        $qb->andWhere('registration.confirmed = true')
            ->andWhere('registration.event = :event')
            ->setParameter(key: 'event', value: $event)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function getAllParticipantsInEvent(Event $event)
    {
        $qb = $this->createQueryBuilder(alias: 'er');

        $qb->select('er.email, er.username', 'user.username as u_username', 'user.email as u_email')
            ->leftJoin(join: 'er.user', alias: 'user')
            ->andWhere('er.event = :event')
            ->setParameter(key: 'event', value: $event)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getByEventQuery(Event $event): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'registration');

        return $qb->andWhere('registration.event = :event')->setParameter(key: 'event', value: $event);
    }

    public function getOneByUserAndEvent(User $user, Event $event): ?EventRegistration
    {
        $qb = $this->getByEventQuery(event: $event);

        return $qb
            ->andWhere('registration.user = :user')
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getOneByUserEmailAndEvent(string $email, Event $event): ?EventRegistration
    {
        $qb = $this->getByEventQuery(event: $event);

        return $qb
            ->andWhere('registration.email = :email')
            ->setParameter(key: 'email', value: $email)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getOneByUsernameAndEvent(string $username, Event $event): ?EventRegistration
    {
        $qb = $this->getByEventQuery(event: $event);

        return $qb
            ->andWhere('registration.username = :username')
            ->setParameter(key: 'username', value: $username)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
}
