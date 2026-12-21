<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|ExternalServiceConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ExternalServiceConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ExternalServiceConfiguration[] findAll()
 *
 * @phpstan-method ExternalServiceConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ExternalServiceConfigurationRepository extends EntityRepository
{
    public function findTwilioConfig(): array
    {
        $qb = $this->createQueryBuilder(alias: 'e')
            ->where(predicates: "e.type LIKE '%twilio%'")
        ;

        return $qb->getQuery()->getResult();
    }
}
