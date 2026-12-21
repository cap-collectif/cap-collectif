<?php

namespace Capco\UserBundle\Repository;

use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\UserTypeOrderField;
use Capco\AppBundle\Traits\LocaleRepositoryTrait;
use Capco\UserBundle\Entity\UserType;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @method null|UserType find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserType findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserType[] findAll()
 *
 * @phpstan-method UserType[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserTypeRepository extends EntityRepository
{
    use LocaleRepositoryTrait;

    /**
     * @return array<int, mixed>
     */
    public function findAllToArray(?string $locale = null): array
    {
        $locale = $this->getLocale(locale: $locale);

        $qb = $this->createQueryBuilder(alias: 'ut')
            ->select(select: 'utt.name as name, ut.id as id')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->where(predicates: 'utt.locale = :locale')
            ->setParameter(key: 'locale', value: $locale)
        ;

        $results = $qb->getQuery()->getArrayResult();

        // Encode IDs as Global IDs for GraphQL compatibility
        $mappedResults = [];

        foreach ($results as $key => $userType) {
            $mappedResults[$key] = [
                'id' => GlobalId::toGlobalId(type: 'UserType', id: $userType['id']),
                'name' => $userType['name'],
            ];
        }

        return $mappedResults;
    }

    /**
     * @param array<string, string> $orderBy
     *
     * @return UserType[]
     */
    public function findAllPaginated(
        int $offset = 0,
        int $limit = 50,
        array $orderBy = [
            'field' => UserTypeOrderField::SORT_FIELD[UserTypeOrderField::CREATED_AT],
            'direction' => OrderDirection::DESC,
        ]
    ): array {
        $qb = $this->createQueryBuilder(alias: 'ut');

        // todo refacto: remake all these order by checks and constants in a consistent and practical system
        if (
            [] !== $orderBy
            && \array_key_exists(key: 'field', array: $orderBy)
            && \array_key_exists(key: 'direction', array: $orderBy)
            && \array_key_exists(key: $orderBy['field'], array: UserTypeOrderField::SORT_FIELD)
            && \array_key_exists(key: $orderBy['direction'], array: OrderDirection::SORT_DIRECTION)
        ) {
            $field = UserTypeOrderField::SORT_FIELD[$orderBy['field']];
            $direction = OrderDirection::SORT_DIRECTION[$orderBy['direction']];
            $qb->orderBy(sort: "p.{$field}", order: $direction);
        }

        return $qb
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findOneBySlug(?string $slug): ?UserType
    {
        $qb = $this->createQueryBuilder(alias: 'ut')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->where(predicates: 'utt.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getUserTypesWithProposalsCountForStep(
        CollectStep $step,
        $limit = null,
        ?string $locale = null
    ) {
        $locale = $this->getLocale(locale: $locale);

        $qb = $this->createQueryBuilder(alias: 'ut')
            ->select(select: 'utt.name as name')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->addSelect(
                select: '(
                SELECT COUNT(p.id) as pCount
                FROM CapcoAppBundle:Proposal p
                LEFT JOIN p.proposalForm pf
                LEFT JOIN p.author pa
                LEFT JOIN pa.userType paut
                WHERE pf.step = :step
                AND p.published = true
                AND paut.id = ut.id
                AND p.trashedStatus IS NULL
            ) as value'
            )
            ->where(predicates: 'utt.locale = :locale')
            ->setParameter(key: 'locale', value: $locale)
            ->setParameter(key: 'step', value: $step)
            ->orderBy(sort: 'value', order: 'DESC')
        ;
        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countAll(): int
    {
        $qb = $this->createQueryBuilder(alias: 'ut')->select(select: 'COUNT(ut.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function remove(UserType $entity, bool $flush = true): void
    {
        $this->_em->remove(entity: $entity);
        if ($flush) {
            $this->_em->flush();
        }
    }
}
