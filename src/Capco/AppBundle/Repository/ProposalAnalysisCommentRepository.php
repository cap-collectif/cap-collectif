<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ProposalAnalysis;
use Doctrine\ORM\EntityRepository;

class ProposalAnalysisCommentRepository extends EntityRepository
{
    public function countByProposalAnalysis(ProposalAnalysis $proposalAnalysis): int
    {
        $qb = $this->createQueryBuilder(alias: 'c')
            ->select(select: 'COUNT(c.id)')
            ->where(predicates: 'c.proposalAnalysis = :proposalAnalysis')
            ->setParameter(key: 'proposalAnalysis', value: $proposalAnalysis)
        ;

        return $qb->getQuery()->getSingleScalarResult() ?? 0;
    }
}
