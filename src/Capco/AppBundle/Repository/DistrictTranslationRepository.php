<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\DistrictTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|DistrictTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DistrictTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DistrictTranslation[] findAll()
 *
 * @phpstan-method DistrictTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DistrictTranslationRepository extends EntityRepository {}
