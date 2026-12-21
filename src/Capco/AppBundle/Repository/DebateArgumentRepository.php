<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Log\LoggerInterface;

/**
 * @method null|DebateArgument find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateArgument findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateArgument[] findAll()
 *
 * @phpstan-method DebateArgument[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateArgumentRepository extends EntityRepository
{
    private LoggerInterface $logger;

    public function setLogger(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * @param null|array<string, mixed> $orderBy
     */
    public function getByDebate(
        Debate $debate,
        int $limit,
        int $offset,
        array $filters = [],
        ?array $orderBy = null
    ): Paginator {
        $qb = $this->getByDebateQueryBuilder(debate: $debate, filters: $filters)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;
        if ($orderBy) {
            $qb->orderBy(sort: 'argument.' . $orderBy['field'], order: $orderBy['direction']);
        }

        return new Paginator(query: $qb);
    }

    public function getOneByDebateAndUser(Debate $debate, User $user): ?DebateArgument
    {
        $qb = $this->getByDebateQueryBuilder(debate: $debate, filters: [])
            ->andWhere('argument.author = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        try {
            return $qb->getQuery()->getOneOrNullResult();
        } catch (NonUniqueResultException) {
            $this->logger->critical(
                message: 'A user has multiple arguments on a debate. This should not happen.',
                context: ['debate' => $debate, 'user' => $user]
            );

            return null;
        }
    }

    public function getUnpublishedByDebateAndUser(Debate $debate, User $user): ?DebateArgument
    {
        $qb = $this->getByDebateQueryBuilder(debate: $debate, filters: [
            'isPublished' => false,
            'isTrashed' => false,
        ])
            ->andWhere('argument.author = :user')
            ->setParameter(key: 'user', value: $user)
        ;

        try {
            return $qb->getQuery()->getOneOrNullResult();
        } catch (NonUniqueResultException) {
            $this->logger->critical(
                message: 'A user has multiple arguments on a debate. This should not happen.',
                context: ['debate' => $debate, 'user' => $user]
            );

            return null;
        }
    }

    public function countByDebate(Debate $debate, array $filters = []): int
    {
        $query = $this->getByDebateQueryBuilder(debate: $debate, filters: $filters)
            ->select(select: 'COUNT(argument)')
            ->getQuery()
        ;

        return (int) $query->getSingleScalarResult();
    }

    public function countByDebateAndUser(Debate $debate, User $user): int
    {
        return (int) $this->createQueryBuilder(alias: 'a')
            ->select(select: 'COUNT(a)')
            ->andWhere('a.debate = :debate')
            ->andWhere('a.author = :user')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'da');
        $qb->where(predicates: 'da.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    /**
     * Get all trashed or unpublished debate arguments for project.
     */
    public function getTrashedByProject(Project $project)
    {
        return $this->createQueryBuilder(alias: 'da')
            ->addSelect('debate', 'author', 'media')
            ->leftJoin(join: 'da.author', alias: 'author')
            ->leftJoin(join: 'author.media', alias: 'media')
            ->leftJoin(join: 'da.debate', alias: 'debate')
            ->leftJoin(join: 'debate.step', alias: 'debate_step')
            ->leftJoin(join: 'debate_step.projectAbstractStep', alias: 'debate_step_pas')
            ->andWhere('debate_step_pas.project = :project')
            ->andWhere('da.trashedAt IS NOT NULL')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'da.trashedAt', order: 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasNewArguments(Debate $debate, mixed $oldestUpdateDate): int
    {
        return $this->createQueryBuilder(alias: 'argument')
            ->select(select: 'COUNT(argument.id)')
            ->where(predicates: 'argument.debate = :debate')
            ->andWhere('argument.updatedAt > :oldestUpdateDate')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'oldestUpdateDate', value: $oldestUpdateDate)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function getByDebateQueryBuilder(Debate $debate, array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'argument')
            ->where(predicates: 'argument.debate = :debate')
            ->setParameter(key: 'debate', value: $debate)
        ;
        if (isset($filters['value'])) {
            $qb->andWhere('argument.type = :value')->setParameter(key: 'value', value: $filters['value']);
        }

        if (isset($filters['isPublished'])) {
            if ($filters['isPublished']) {
                $qb->andWhere('argument.published = true');
            } elseif (false === $filters['isPublished']) {
                $qb->andWhere('argument.published = false');
            }
        }

        if (isset($filters['isTrashed'])) {
            if (false === $filters['isTrashed']) {
                $qb->andWhere('argument.trashedStatus IS NULL');
            } elseif ($filters['isTrashed']) {
                $qb->andWhere('argument.trashedStatus IS NOT NULL');
            }
        }

        return $qb;
    }
}
