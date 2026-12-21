<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SSO\FacebookSSOConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|FacebookSSOConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|FacebookSSOConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method FacebookSSOConfiguration[] findAll()
 *
 * @phpstan-method FacebookSSOConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class FacebookSSOConfigurationRepository extends EntityRepository
{
    // one and only one configuration is expected
    public function get(): ?FacebookSSOConfiguration
    {
        return $this->findOneBy(criteria: []);
    }
}
