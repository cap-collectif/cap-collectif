<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectTab;
use Capco\AppBundle\Entity\ProjectTabPresentation;
use Doctrine\ORM\EntityRepository;

class ProjectTabRepository extends EntityRepository
{
    public function isSlugUsedInProject(Project $project, string $slug, ?ProjectTab $excludedTab = null): bool
    {
        $qb = $this->createQueryBuilder(alias: 'projectTab')
            ->select(select: 'COUNT(projectTab.id)')
            ->andWhere('projectTab.project = :project')
            ->andWhere('projectTab.slug = :slug')
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'slug', value: $slug)
        ;

        if (null !== $excludedTab) {
            $qb
                ->andWhere('projectTab.id != :excludedTabId')
                ->setParameter(key: 'excludedTabId', value: $excludedTab->getId())
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function hasPresentationTab(Project $project, ?ProjectTab $excludedTab = null): bool
    {
        $qb = $this->createQueryBuilder(alias: 'projectTab');
        $qb
            ->select(select: 'COUNT(projectTab.id)')
            ->andWhere('projectTab.project = :project')
            ->andWhere('projectTab INSTANCE OF :type')
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'type', value: $this->_em->getClassMetadata(className: ProjectTabPresentation::class))
        ;

        if (null !== $excludedTab) {
            $qb
                ->andWhere('projectTab.id != :excludedTabId')
                ->setParameter(key: 'excludedTabId', value: $excludedTab->getId())
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
