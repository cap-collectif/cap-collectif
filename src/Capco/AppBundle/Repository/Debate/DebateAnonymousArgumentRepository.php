<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\DTO\DebateAnonymousParticipationHashData;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Doctrine\ORM\EntityRepository;

class DebateAnonymousArgumentRepository extends EntityRepository
{
    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'daa');
        $qb->where(predicates: 'daa.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    public function findOneByHashData(
        DebateAnonymousParticipationHashData $hashData
    ): ?DebateAnonymousArgument {
        return $this->findOneBy(criteria: [
            'token' => $hashData->getToken(),
            'type' => $hashData->getType(),
        ]);
    }

    public function getDebateAnonymousArguments(Debate $debate, int $anonymousArgumentsOffset, int $maxResults): array
    {
        $qb = $this->createQueryBuilder(alias: 'daa');
        $qb->where(predicates: 'daa.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
            ->setFirstResult(firstResult: $anonymousArgumentsOffset)
            ->setMaxResults(maxResults: $maxResults)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'daa')
            ->select(select: 'COUNT(daa.id)')
            ->where(predicates: 'daa.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countPublishedByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'daa')
            ->select(select: 'COUNT(daa.id)')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daa.published = true')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countDistinctPublishedTokensByDebate(Debate $debate): int
    {
        return (int) $this->createQueryBuilder(alias: 'daa')
            ->select(select: 'COUNT(DISTINCT daa.token)')
            ->where(predicates: 'daa.debate = :debate')
            ->andWhere('daa.published = true')
            ->andWhere('daa.trashedStatus IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return list<string>
     */
    public function getDistinctTokensByDebate(Debate $debate): array
    {
        $rows = $this->createQueryBuilder(alias: 'daa')
            ->select(select: 'DISTINCT daa.token AS token')
            ->where(predicates: 'daa.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getArrayResult()
        ;

        $transform = static fn (array $row): ?string => $row['token'] ?? null;

        $mappedRows = [];

        foreach ($rows as $key => $row) {
            $mappedRows[$key] = $transform(row: $row);
        }

        return array_values(array: array_filter(array: $mappedRows));
    }
}
