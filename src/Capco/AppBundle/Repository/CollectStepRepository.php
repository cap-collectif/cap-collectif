<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;

class CollectStepRepository extends AbstractStepRepository
{
    /**
     * Get last enabled collect steps.
     *
     * @param int $limit
     * @param int $offset
     *
     * @return Paginator
     */
    public function getLastEnabled($limit = 1, $offset = 0)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('pas', 'p')
            ->leftJoin('cs.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->addOrderBy('p.publishedAt', 'DESC')
        ;

        $qb->setMaxResults($limit);
        $qb->setFirstResult($offset);

        return new Paginator(query: $qb, fetchJoinCollection: $fetchJoin = true);
    }

    public function getCollectStepsForProject(Project $project): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('pas')
            ->leftJoin('cs.projectAbstractStep', 'pas')
            ->andWhere('pas.project = :project')
            ->setParameter('project', $project)
            ->orderBy('pas.position', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getBySlug(string $slug, string $projectSlug): ?CollectStep
    {
        $collectStep = parent::getBySlug(slug: $slug, projectSlug: $projectSlug);

        if (null === $collectStep) {
            return null;
        }

        \assert(assertion: $collectStep instanceof CollectStep);

        return $collectStep;
    }

    public function findProposalArchivableSteps(): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->where(predicates: 's.proposalArchivedTime > 0')
            ->andWhere('s.voteThreshold > 0')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<CollectStep>
     */
    public function findByParticipantWithVotes(Participant $participant): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->join(join: 's.collectVotes', alias: 'v')
            ->where(predicates: 'v.participant = :participant')
            ->setParameter(key: 'participant', value: $participant)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<CollectStep>
     */
    public function findByEnabledImapConfig(): array
    {
        return $this->createQueryBuilder(alias: 's')
            ->join(join: 's.collectStepImapServerConfig', alias: 'csi')
            ->andWhere('s.isCollectByEmailEnabled = true')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findVocalContributionStep(): ?CollectStep
    {
        $step = $this->findOneBy(criteria: ['isVocalContributionEnabled' => true]);
        if (null === $step) {
            return null;
        }

        \assert(assertion: $step instanceof CollectStep);

        return $step;
    }

    /**
     * Only one collect step can receive the vocal contributions.
     */
    public function disableVocalContributionExcept(CollectStep $collectStep): void
    {
        $this->createQueryBuilder(alias: 's')
            ->update()
            ->set(key: 's.isVocalContributionEnabled', value: ':disabled')
            ->andWhere('s.isVocalContributionEnabled = true')
            ->andWhere('s.id != :id')
            ->setParameter(key: 'disabled', value: false)
            ->setParameter(key: 'id', value: $collectStep->getId())
            ->getQuery()
            ->execute()
        ;
    }

    /**
     * @return array<CollectStep>
     */
    public function findWithVotes(): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->join(join: 's.collectVotes', alias: 'v')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<CollectStep>
     */
    public function findWithProposalForm(): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->join(join: 's.proposalForm', alias: 'f')
        ;

        return $qb->getQuery()->getResult();
    }

    protected function getIsEnabledQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 'cs')
            ->andWhere('cs.isEnabled = :isEnabled')
            ->setParameter(key: 'isEnabled', value: true)
        ;
    }
}
