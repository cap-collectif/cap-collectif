<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Command\Service\ExportInterface\ExportableDebateContributionInterface;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|Debate find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Debate findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Debate[] findAll()
 *
 * @phpstan-method Debate[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateRepository extends EntityRepository
{
    public function findAllIds(): array
    {
        return array_column(
            array: $this->createQueryBuilder(alias: 'debate')
                ->select(select: 'debate.id')
                ->getQuery()
                ->getArrayResult(),
            column_key: 'id'
        );
    }

    public function hasNewParticipants(Debate $debate, $oldestUpdateDate): int
    {
        return $this->createQueryBuilder(alias: 'debate')
            ->select(select: 'COUNT(participant.id)')
            ->join(join: 'debate.participants', alias: 'participant')
            ->where(predicates: 'debate.id = :debateId')
            ->andWhere('participant.updatedAt > :oldestUpdateDate')
            ->setParameter(key: 'debateId', value: $debate->getId())
            ->setParameter(key: 'oldestUpdateDate', value: $oldestUpdateDate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return Debate[]
     */
    public function findDebateByAllArgumentsWithConfirmedUser(int $debateOffset, int $maxResults): array
    {
        $qb = $this->createQueryBuilder(alias: 'debate');
        $qb
            ->leftJoin(join: 'debate.arguments', alias: 'arguments')
            ->leftJoin(join: 'arguments.author', alias: 'argumentsAuthor')
            ->leftJoin(join: 'debate.anonymousArguments', alias: 'anonymousArguments')
            ->where(
                predicates: $qb->expr()->orX(
                    $qb->expr()->andX(
                        $qb->expr()->isNotNull(x: 'arguments.id'),
                        $qb->expr()->isNull(x: 'argumentsAuthor.confirmationToken')
                    ),
                    $qb->expr()->andX(
                        $qb->expr()->isNotNull(x: 'anonymousArguments.id'),
                        $qb->expr()->isNotNull(x: 'anonymousArguments.publishedAt'),
                    )
                )
            )
            ->setFirstResult(firstResult: $debateOffset)
            ->setMaxResults(maxResults: $maxResults)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return ExportableDebateContributionInterface[]
     */
    public function getDebateArgumentsAndDebateAnonymousArgumentsConfirmed(Debate $debate, int $anonymousArgumentsOffset, int $maxResults): array
    {
        $qbDebateArgument = $this->getEntityManager()->createQueryBuilder()
            ->select(select: 'a')
            ->from(from: 'CapcoAppBundle:Debate\DebateArgument', alias: 'a')
            ->leftJoin(join: 'a.author', alias: 'au')
            ->where(predicates: 'a.debate = :debate')
            ->andWhere('au.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->orderBy(sort: 'a.id', order: 'ASC')
            ->setFirstResult(firstResult: $anonymousArgumentsOffset)
            ->setMaxResults(maxResults: $maxResults)
            ->orderBy(sort: 'au.id', order: 'ASC')
            ->addOrderBy(sort: 'a.id', order: 'ASC')
        ;

        $arguments = $qbDebateArgument->getQuery()->getResult();
        $qbDebateAnonymousArgument = $this->_em->createQueryBuilder()
            ->select(select: 'daa')
            ->from(from: 'CapcoAppBundle:Debate\DebateAnonymousArgument', alias: 'daa')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daa.publishedAt IS NOT NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->orderBy(sort: 'daa.id', order: 'ASC')
            ->setFirstResult(firstResult: $anonymousArgumentsOffset)
            ->setMaxResults(maxResults: $maxResults)
            ->orderBy(sort: 'daa.id', order: 'ASC')
        ;

        $anonymousArguments = $qbDebateAnonymousArgument->getQuery()->getResult();

        return [...$arguments, ...$anonymousArguments];
    }

    /**
     * @return iterable<DebateArgument>
     */
    public function getDebateArgumentsConfirmedToIterable(Debate $debate): iterable
    {
        $qbDebateArgument = $this->getEntityManager()->createQueryBuilder()
            ->select(select: 'a')
            ->from(from: 'CapcoAppBundle:Debate\DebateArgument', alias: 'a')
            ->join(join: 'a.author', alias: 'au')
            ->where(predicates: 'a.debate = :debate')
            ->andWhere('au.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return $qbDebateArgument->getQuery()->toIterable();
    }

    public function getDebateArgumentsConfirmedCount(Debate $debate): int
    {
        $qbDebateArgument = $this->getEntityManager()->createQueryBuilder()
            ->select(select: 'COUNT(a)')
            ->from(from: 'CapcoAppBundle:Debate\DebateArgument', alias: 'a')
            ->leftJoin(join: 'a.author', alias: 'au')
            ->where(predicates: 'a.debate = :debate')
            ->andWhere('au.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return (int) $qbDebateArgument->getQuery()->getSingleScalarResult();
    }

    /**
     * @return iterable<DebateAnonymousArgument>
     */
    public function getDebateAnonymousArgumentsConfirmedToIterable(Debate $debate): iterable
    {
        $qbDebateAnonymousArgument = $this->_em->createQueryBuilder()
            ->select(select: 'daa')
            ->from(from: 'CapcoAppBundle:Debate\DebateAnonymousArgument', alias: 'daa')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daa.publishedAt IS NOT NULL')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return $qbDebateAnonymousArgument->getQuery()->toIterable();
    }

    public function getDebateAnonymousArgumentsConfirmedCount(Debate $debate): int
    {
        $qbDebateAnonymousArgument = $this->_em->createQueryBuilder()
            ->select(select: 'COUNT(daa)')
            ->from(from: 'CapcoAppBundle:Debate\DebateAnonymousArgument', alias: 'daa')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daa.publishedAt IS NOT NULL')
            ->setParameter(key: 'debate', value: $debate)
        ;

        return (int) $qbDebateAnonymousArgument->getQuery()->getSingleScalarResult();
    }

    public function hasNewArgumentsForADebate(Debate $debate, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'debate');
        $qb
            ->select(select: 'count(arguments.id) + count(anonymousArguments.id)')
            ->leftJoin(join: 'debate.arguments', alias: 'arguments')
            ->leftJoin(join: 'debate.anonymousArguments', alias: 'anonymousArguments')
            ->where(predicates: 'debate.id = :debate')
            ->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->gt(x: 'arguments.updatedAt', y: ':lastCheck'),
                    $qb->expr()->gt(x: 'anonymousArguments.updatedAt', y: ':lastCheck')
                )
            )
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate)
        ;

        if ($qb->getQuery()->getSingleScalarResult() > 0) {
            return true;
        }

        return false;
    }
}
