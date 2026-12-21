<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\Proposal;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|OfficialResponse find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|OfficialResponse findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method OfficialResponse[] findAll()
 *
 * @phpstan-method OfficialResponse[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class OfficialResponseRepository extends EntityRepository
{
    public function getByProposal(Proposal $proposal, bool $onlyPublished = true): ?OfficialResponse
    {
        $filters = [
            'proposal' => $proposal,
        ];
        if ($onlyPublished) {
            $filters['isPublished'] = true;
        }

        return $this->findOneBy(criteria: $filters);
    }

    public function findPlanned(\DateTimeInterface $publishedAt): array
    {
        return $this->createQueryBuilder(alias: 'response')
            ->where(predicates: 'response.isPublished = 0')
            ->AndWhere('response.publishedAt < :publishedAt')
            ->setParameter(key: 'publishedAt', value: $publishedAt)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countPublishedBetween(\DateTime $from, \DateTime $to, string $proposalId): int
    {
        $query = $this->createQueryBuilder(alias: 'response')
            ->select(select: 'COUNT(DISTINCT response)')
            ->andWhere('response.isPublished = true')
            ->leftJoin(join: 'response.proposal', alias: 'proposal')
            ->andWhere('proposal.id = :id')
            ->setParameter(key: 'id', value: $proposalId)
        ;

        $query
            ->andWhere($query->expr()->between(val: 'response.publishedAt', x: ':from', y: ':to'))
            ->setParameter(key: 'from', value: $from)
            ->setParameter(key: 'to', value: $to)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }
}
