<?php

namespace Capco\AppBundle\Repository\Security;

use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\Expr\Join;

/**
 * @method null|UserIdentificationCode find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|UserIdentificationCode findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method UserIdentificationCode[] findAll()
 *
 * @phpstan-method UserIdentificationCode[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserIdentificationCodeRepository extends EntityRepository
{
    public function findCodeUsedOrNot(string $code)
    {
        $qb = $this->getEntityManager()
            ->getConnection()
            ->executeQuery(
                sql: 'select uic.identification_code, fu.id as isUsedByUser, p.id as isUsedByParticipant
                     from user_identification_code uic
                     left join fos_user fu ON fu.user_identification_code = uic.identification_code
                     left join participant p ON p.user_identification_code = uic.identification_code
                     where uic.identification_code = ?
                     ',
                params: [$code]
            )
        ;

        return $qb->fetchAssociative();
    }

    public function getPlainCodes(): array
    {
        $data = $this->createQueryBuilder(alias: 'uic')
            ->select(select: 'uic.identificationCode')
            ->getQuery()
            ->getArrayResult()
        ;

        return array_column(array: $data, column_key: 'identificationCode');
    }

    public function countCodeUsedInList(UserIdentificationCodeList $list): int
    {
        $qb = $this->createQueryBuilder(alias: 'uic')
            ->select(select: 'count(uic)')
            ->join(
                join: User::class,
                alias: 'fu',
                conditionType: Join::WITH,
                condition: 'uic.identificationCode = fu.userIdentificationCode'
            )
            ->where(predicates: 'fu.id is not null')
            ->andWhere('uic.list = :list')
            ->setParameter(key: 'list', value: $list)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }
}
