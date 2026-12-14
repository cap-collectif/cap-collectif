<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class ContactFormRepository extends EntityRepository
{
    public function getAll(?int $limit = null): array
    {
        $qb = $this->createQueryBuilder(alias: 'cf');

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->execute();
    }
}
