<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Section\SectionTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SectionTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SectionTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SectionTranslation[] findAll()
 *
 * @phpstan-method SectionTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SectionTranslationRepository extends EntityRepository {}
