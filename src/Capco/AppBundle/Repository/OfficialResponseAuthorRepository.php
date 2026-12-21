<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|OfficialResponseAuthor find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|OfficialResponseAuthor findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method OfficialResponseAuthor[] findAll()
 *
 * @phpstan-method OfficialResponseAuthor[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OfficialResponseAuthorRepository extends EntityRepository {}
