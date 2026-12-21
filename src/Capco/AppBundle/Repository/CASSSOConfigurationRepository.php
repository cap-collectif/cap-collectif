<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|CASSSOConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|CASSSOConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method CASSSOConfiguration[] findAll()
 *
 * @phpstan-method CASSSOConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class CASSSOConfigurationRepository extends EntityRepository
{
    // one and only one configuration is expected
    public function get(): ?CASSSOConfiguration
    {
        return $this->findOneBy(criteria: []);
    }
}
