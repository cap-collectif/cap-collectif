<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|LogicJump find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|LogicJump findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method LogicJump[] findAll()
 *
 * @phpstan-method LogicJump[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class LogicJumpRepository extends EntityRepository
{
    public function findDestinationJumps(AbstractQuestion $question): iterable
    {
        return $this->createQueryBuilder(alias: 'j')
            ->join(join: 'j.destination', alias: 'd')
            ->where(predicates: 'j.destination = :question')
            ->setParameter(key: 'question', value: $question)
            ->getQuery()
            ->getResult()
        ;
    }
}
