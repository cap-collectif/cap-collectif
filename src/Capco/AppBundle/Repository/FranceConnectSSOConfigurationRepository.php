<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|FranceConnectSSOConfiguration find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|FranceConnectSSOConfiguration findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method FranceConnectSSOConfiguration[] findAll()
 *
 * @phpstan-method FranceConnectSSOConfiguration[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class FranceConnectSSOConfigurationRepository extends EntityRepository {}
