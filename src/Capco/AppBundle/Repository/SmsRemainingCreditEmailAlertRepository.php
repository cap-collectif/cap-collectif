<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SmsRemainingCreditEmailAlert;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SmsRemainingCreditEmailAlert find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SmsRemainingCreditEmailAlert findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SmsRemainingCreditEmailAlert[] findAll()
 *
 * @phpstan-method SmsRemainingCreditEmailAlert[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SmsRemainingCreditEmailAlertRepository extends EntityRepository {}
