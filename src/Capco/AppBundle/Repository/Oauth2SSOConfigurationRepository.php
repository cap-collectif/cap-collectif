<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|Oauth2SSOConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Oauth2SSOConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Oauth2SSOConfiguration[] findAll()
 *
 * @phpstan-method Oauth2SSOConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class Oauth2SSOConfigurationRepository extends EntityRepository {}
