<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|AnalysisConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|AnalysisConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method AnalysisConfiguration[] findAll()
 *
 * @phpstan-method AnalysisConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class AnalysisConfigurationRepository extends EntityRepository
{
    public function findNotProcessedAnalysisConfiguration(?\DateTime $to): iterable
    {
        $to ??= new \DateTime();
        $from = clone $to;
        $from->modify(modifier: '-2 hours');
        $qb = $this->createQueryBuilder(alias: 'c');
        $qb = $qb
            // We considered all analysis not processed which have an effectiveDate already passed
            ->andWhere($qb->expr()->between(val: 'c.effectiveDate', x: ':from', y: ':to'))
            ->andWhere('c.effectiveDateProcessed = 0')
            ->andWhere('c.proposalForm IS NOT NULL')
            ->leftJoin(join: 'c.proposalForm', alias: 'proposalForm')
            ->setParameters(parameters: [
                'from' => $from,
                'to' => $to,
            ])
            ->getQuery()
        ;

        return $qb->getResult();
    }
}
