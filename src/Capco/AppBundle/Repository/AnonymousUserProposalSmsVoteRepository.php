<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AnonymousUserProposalSmsVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|AnonymousUserProposalSmsVote find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|AnonymousUserProposalSmsVote findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method AnonymousUserProposalSmsVote[] findAll()
 *
 * @phpstan-method AnonymousUserProposalSmsVote[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class AnonymousUserProposalSmsVoteRepository extends EntityRepository
{
    public function findByPhoneAndCollectStepWithinOneMinuteRange(
        string $phone,
        Proposal $proposal,
        CollectStep $collectStep
    ): array {
        $qb = $this->findByPhoneAndProposalWithinOneMinuteRangeQueryBuilder(phone: $phone, proposal: $proposal);
        $qb->andWhere('a.collectStep = :collectStep')->setParameter(key: 'collectStep', value: $collectStep);

        return $qb->getQuery()->getResult();
    }

    public function findByPhoneAndSelectionStepWithinOneMinuteRange(
        string $phone,
        Proposal $proposal,
        SelectionStep $selectionStep
    ): array {
        $qb = $this->findByPhoneAndProposalWithinOneMinuteRangeQueryBuilder(phone: $phone, proposal: $proposal);
        $qb->andWhere('a.selectionStep = :selectionStep')->setParameter(
            key: 'selectionStep',
            value: $selectionStep
        );

        return $qb->getQuery()->getResult();
    }

    public function findMostRecentSmsByCollectStep(
        string $phone,
        Proposal $proposal,
        CollectStep $collectStep
    ): ?AnonymousUserProposalSmsVote {
        $qb = $this->findMostRecentSmsQueryBuilder(phone: $phone, proposal: $proposal);
        $qb->andWhere('a.collectStep = :collectStep')->setParameter(key: 'collectStep', value: $collectStep);

        return $qb->getQuery()->getResult()[0] ?? null;
    }

    public function findMostRecentSmsBySelectionStep(
        string $phone,
        Proposal $proposal,
        SelectionStep $selectionStep
    ): ?AnonymousUserProposalSmsVote {
        $qb = $this->findMostRecentSmsQueryBuilder(phone: $phone, proposal: $proposal);
        $qb->andWhere('a.selectionStep = :selectionStep')->setParameter(
            key: 'selectionStep',
            value: $selectionStep
        );

        return $qb->getQuery()->getResult()[0] ?? null;
    }

    public function countApprovedSms(): int
    {
        $status = AnonymousUserProposalSmsVote::APPROVED;

        return (int) $this->createQueryBuilder(alias: 'a')
            ->select(select: 'COUNT(a.id)')
            ->where(predicates: 'a.status = :status')
            ->setParameter(key: 'status', value: $status)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    private function findByPhoneAndProposalWithinOneMinuteRangeQueryBuilder(
        string $phone,
        Proposal $proposal
    ): QueryBuilder {
        $fromDate = (new \DateTime())->modify(modifier: '-1 minute')->format(format: 'Y-m-d H:i:s');
        $toDate = (new \DateTime())->format(format: 'Y-m-d H:i:s');

        return $this->createQueryBuilder(alias: 'a')
            ->andWhere('a.phone = :phone')
            ->andWhere('a.proposal = :proposal')
            ->andWhere('a.createdAt BETWEEN :fromDate AND :toDate')
            ->setParameter(key: 'phone', value: $phone)
            ->setParameter(key: 'proposal', value: $proposal)
            ->setParameter(key: 'fromDate', value: $fromDate)
            ->setParameter(key: 'toDate', value: $toDate)
        ;
    }

    private function findMostRecentSmsQueryBuilder(string $phone, Proposal $proposal): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'a')
            ->where(predicates: 'a.phone = :phone')
            ->andWhere('a.proposal = :proposal')
            ->orderBy(sort: 'a.createdAt', order: 'DESC')
            ->setParameter(key: 'phone', value: $phone)
            ->setParameter(key: 'proposal', value: $proposal)
        ;
    }
}
