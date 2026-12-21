<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Section\SectionCarrouselElement;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SectionCarrouselElement find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SectionCarrouselElement findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SectionCarrouselElement[] findAll()
 *
 * @phpstan-method SectionCarrouselElement[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 *
 * @extends EntityRepository<SectionCarrouselElement>
 */
class SectionCarrouselElementRepository extends EntityRepository {}
