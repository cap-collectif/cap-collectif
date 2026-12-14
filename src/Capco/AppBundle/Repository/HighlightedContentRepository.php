<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

/**
 * HighlightedContentRepository.
 */
class HighlightedContentRepository extends EntityRepository implements PositionableRepository
{
    /**
     * Get all sections ordered by position.
     *
     * @return mixed
     */
    public function getAllOrderedByPosition(?int $limit = null)
    {
        $qb = $this->createQueryBuilder(alias: 's')->orderBy(sort: 's.position', order: 'ASC');

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * Get all enabled sections ordered by position.
     *
     * @return mixed
     */
    public function getEnabledOrderedByPosition()
    {
        return $this->getAllOrderedByPosition();
    }
}
