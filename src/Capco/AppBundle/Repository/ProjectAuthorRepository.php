<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Doctrine\ORM\EntityRepository;

class ProjectAuthorRepository extends EntityRepository
{
    public function findOneByUserOrOrganization(Project $project, Author $author): ?ProjectAuthor
    {
        $qb = $this->createQueryBuilder(alias: 'pa');
        $qb->andWhere('pa.project = :project')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb->expr()->eq(x: 'pa.user', y: ':author'),
                        $qb->expr()->eq(x: 'pa.organization', y: ':author')
                    )
            )
            ->setParameter(key: 'author', value: $author)
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }
}
