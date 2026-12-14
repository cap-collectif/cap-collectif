<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\QueryBuilder;

trait ContributionRepositoryTrait
{
    /**
     * @return array<int, object>
     *
     * @throws \Exception
     */
    public function findCreatedSinceIntervalByAuthor(
        ContributorInterface $author,
        string $interval,
        string $authorField = 'author'
    ): array {
        $now = new \DateTime();
        $from = (new \DateTime())->sub(interval: new \DateInterval(duration: $interval));

        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->andWhere($qb->expr()->between(val: 'o.createdAt', x: ':from', y: ':to'))
            ->andWhere('o.' . $authorField . ' = :author')
            ->setParameters(parameters: ['from' => $from, 'to' => $now, 'author' => $author])
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function searchByBodyOrAuthorUsername(QueryBuilder $qb, string $search, string $alias): void
    {
        $qb->leftJoin(join: "{$alias}.author", alias: 'a')
            ->andWhere("{$alias}.body LIKE :search OR a.username LIKE :search")
            ->setParameter(key: 'search', value: "%{$search}%")
        ;
    }

    public function countPublished(): int
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->select(select: 'count(DISTINCT o.id)')->andWhere('o.published = true');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countUnpublished(): int
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->select(select: 'count(DISTINCT o.id)')->andWhere('o.published = false');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    // Only for trashable contribution
    public function countTrashed(): int
    {
        $qb = $this->createQueryBuilder(alias: 'o');
        $qb->select(select: 'count(DISTINCT o.id)')->andWhere('o.trashedAt IS NOT NULL');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<int, object>
     */
    public function getVotesByProject(Project $project): array
    {
        $steps = $project->getSteps();
        $stepIds = [];

        foreach ($steps->toArray() as $key => $projectAbstractStep) {
            $stepIds[$key] = $projectAbstractStep->getStep()->getId();
        }

        $qb = $this->createQueryBuilder(alias: 'v');
        $qb->leftJoin(join: 'v.proposal', alias: 'p')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->leftJoin(join: 'pf.step', alias: 'pfs')
            ->andWhere($qb->expr()->in(x: 'pfs.id', y: ':stepIds'))
        ;

        $qb->setParameters(parameters: [
            ':stepIds' => $stepIds,
        ]);

        return $qb->getQuery()->getResult();
    }

    public function getContributionsViewerCanSee(
        QueryBuilder $qb,
        User $viewer,
        string $viewerParamName = 'viewer'
    ): QueryBuilder {
        $qb->andWhere(
            $qb
                ->expr()
                ->orX(
                    $qb
                        ->expr()
                        ->orX(
                            $qb
                                ->expr()
                                ->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC),
                            $qb->expr()->eq(x: ':' . $viewerParamName, y: 'pr_au.user')
                        ),
                    $qb
                        ->expr()
                        ->andX(
                            $qb
                                ->expr()
                                ->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_CUSTOM),
                            $qb->expr()->in(x: 'prvg.id', y: ':prvgId')
                        ),
                    $qb
                        ->expr()
                        ->andX(
                            $qb->expr()->in(x: 'pro.visibility', y: ':visibility'),
                            $qb
                                ->expr()
                                ->lt(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_CUSTOM)
                        )
                )
        );

        $qb->setParameter(key: ':prvgId', value: $viewer->getUserGroupIds());
        $qb->setParameter(
            key: ':visibility',
            value: ProjectVisibilityMode::getProjectVisibilityByRoles(user: $viewer)
        );

        return $qb;
    }
}
