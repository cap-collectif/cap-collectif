<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SenderEmail;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SenderEmail find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SenderEmail findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SenderEmail[] findAll()
 *
 * @phpstan-method SenderEmail[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SenderEmailRepository extends EntityRepository
{
    public function getDefault(): SenderEmail
    {
        return $this->findOneBy(criteria: [
            'isDefault' => true,
        ]);
    }
}
