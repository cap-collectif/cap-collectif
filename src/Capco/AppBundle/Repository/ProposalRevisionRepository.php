<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|ProposalRevision find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ProposalRevision findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ProposalRevision[] findAll()
 *
 * @phpstan-method ProposalRevision[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ProposalRevisionRepository extends EntityRepository
{
    public function findByStateAndExpireBefore(
        Proposal $proposal,
        ?string $state,
        ?\DateTime $expiresBefore,
        int $offset = 0,
        int $limit = 100
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        if ($state) {
            $qb->andWhere('pr.state = :state')->setParameter(key: 'state', value: $state);
        }
        if ($expiresBefore) {
            $qb->andWhere('pr.expiresAt < :expiresBefore')->setParameter(
                key: 'expiresBefore',
                value: $expiresBefore
            );
        }
        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return new Paginator(query: $qb);
    }

    public function countForProposalByStateAndExpireBefore(
        Proposal $proposal,
        ?string $state,
        ?\DateTime $expiresBefore
    ): int {
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->select(select: 'COUNT(pr.id)')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        if ($state) {
            $qb->andWhere('pr.state = :state')->setParameter(key: 'state', value: $state);
        }
        if ($expiresBefore) {
            $qb->andWhere('pr.expiresAt < :expiresBefore')->setParameter(
                key: 'expiresBefore',
                value: $expiresBefore
            );
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findRevisionsPaginatedInPendingNotExpired(
        Proposal $proposal,
        int $offset = 0,
        int $limit = 100
    ): Paginator {
        $expiresAt = new \DateTime();

        $qb = $this->createQueryBuilder(alias: 'pr')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->andWhere('pr.state = :state')
            ->andWhere('pr.expiresAt > :expiresAt')
            ->setParameter(key: 'state', value: 'pending')
            ->setParameter(key: 'expiresAt', value: $expiresAt)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function getRevisionsInPendingNotExpired(
        Proposal $proposal,
        ProposalRevision $revision
    ): array {
        $expiresAt = new \DateTime();

        $qb = $this->createQueryBuilder(alias: 'pr')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->andWhere('pr.state = :state')
            ->andWhere('pr.expiresAt > :expiresAt')
            ->andWhere('pr.id != :currentRevision')
            ->setParameter(key: 'state', value: 'pending')
            ->setParameter(key: 'currentRevision', value: $revision)
            ->setParameter(key: 'expiresAt', value: $expiresAt)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countForProposalWithRevisionsInPendingNotExpired(Proposal $proposal): int
    {
        $expiresAt = new \DateTime();
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->select(select: 'COUNT(pr.id)')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->andWhere('pr.state = :state')
            ->andWhere('pr.expiresAt > :expiresAt')
            ->setParameter(key: 'state', value: 'pending')
            ->setParameter(key: 'expiresAt', value: $expiresAt)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countByProposal(Proposal $proposal): int
    {
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->select(select: 'COUNT(pr.id)')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getRevisionsByProposalPaginated(
        Proposal $proposal,
        int $offset = 0,
        int $limit = 100
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'pr')
            ->leftJoin(join: 'pr.proposal', alias: 'p')
            ->andWhere('p.id = :proposal')
            ->setParameter(key: 'proposal', value: $proposal)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }
}
