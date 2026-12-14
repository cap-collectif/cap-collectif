<?php

namespace Capco\AppBundle\Traits;

trait AnonymousVoteRepositoryTrait
{
    public function getAnonymousCount(): int
    {
        $qb = $this->createQueryBuilder(alias: 'v')
            ->select(select: 'count(DISTINCT v.email)')
            ->where(predicates: 'v.user IS NULL')
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }
}
