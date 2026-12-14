<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Enum\ProposalStatementState;
use Doctrine\ORM\EntityRepository;

class ProposalDecisionRepository extends EntityRepository
{
    public function findUserProcessedProposalByIds(array $ids): iterable
    {
        return $this->createQueryBuilder(alias: 'pd')
            ->leftJoin(join: 'pd.proposal', alias: 'p')
            ->andWhere('p.id IN (:ids)')
            ->andWhere('pd.state = :state')
            ->setParameter(key: 'ids', value: $ids)
            ->setParameter(key: 'state', value: ProposalStatementState::DONE)
            ->getQuery()
            ->getResult()
        ;
    }
}
