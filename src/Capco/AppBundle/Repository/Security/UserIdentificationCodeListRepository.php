<?php

namespace Capco\AppBundle\Repository\Security;

use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|UserIdentificationCodeList find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserIdentificationCodeList findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserIdentificationCodeList[] findAll()
 *
 * @phpstan-method UserIdentificationCodeList[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserIdentificationCodeListRepository extends EntityRepository {}
