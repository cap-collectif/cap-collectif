<?php

namespace Capco\AppBundle\Repository\Organization;

use Capco\AppBundle\Entity\Organization\OrganizationTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|OrganizationTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|OrganizationTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method OrganizationTranslation[] findAll()
 *
 * @phpstan-method OrganizationTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationTranslationRepository extends EntityRepository {}
