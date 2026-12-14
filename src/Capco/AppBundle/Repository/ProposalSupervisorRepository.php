<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ProposalSupervisor;
use Doctrine\ORM\EntityRepository;

/**
 * @method findBySupervisor(\Capco\UserBundle\Entity\User $user, array $array, int $limit, int $offset)
 * @method findBySupervisorAndProposal(\Capco\UserBundle\Entity\User $user, \Capco\AppBundle\Entity\Proposal $proposal)
 * @method findByProposal(\Capco\AppBundle\Entity\Proposal $proposal)
 */
class ProposalSupervisorRepository extends EntityRepository
{
    public function findByProposalIds(array $proposalIds = []): array
    {
        return $this->createQueryBuilder(alias: 'ps')
            ->andWhere('ps.proposal IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposalIds)
            ->getQuery()
            ->getResult()
        ;
    }

    public function deleteByProposalIds(array $proposalIds)
    {
        return $this->createQueryBuilder(alias: 'ps')
            ->delete(delete: ProposalSupervisor::class, alias: 'proposalSupervisor')
            ->andWhere('proposalSupervisor.proposal IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposalIds)
            ->getQuery()
            ->getResult()
        ;
    }
}
