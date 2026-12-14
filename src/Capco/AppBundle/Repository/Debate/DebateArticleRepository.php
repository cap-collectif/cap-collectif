<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArticle;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|DebateArticle find($id, $lockMode = null, $lockVersion = null)
 * @method null|DebateArticle findOneBy(array $criteria, array $orderBy = null)
 * @method DebateArticle[]    findAll()
 * @method DebateArticle[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DebateArticleRepository extends EntityRepository
{
    public function getByDebate(Debate $debate, int $limit, int $offset): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'da')
            ->andWhere('da.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;

        $qb->setFirstResult(firstResult: $offset);
        $qb->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countByDebate(Debate $debate): int
    {
        $qb = $this->createQueryBuilder(alias: 'da')
            ->select(select: 'COUNT(da)')
            ->andWhere('da.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
