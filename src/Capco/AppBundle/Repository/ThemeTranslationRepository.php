<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ThemeTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|ThemeTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ThemeTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ThemeTranslation[] findAll()
 *
 * @phpstan-method ThemeTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ThemeTranslationRepository extends EntityRepository {}
