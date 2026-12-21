<?php

namespace Capco\UserBundle\Repository;

use Capco\UserBundle\Entity\UserTypeTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|UserTypeTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserTypeTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserTypeTranslation[] findAll()
 *
 * @phpstan-method UserTypeTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserTypeTranslationRepository extends EntityRepository {}
