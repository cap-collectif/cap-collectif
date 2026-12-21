<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\ResultSetMapping;

/**
 * @method null|ConsultationStep find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ConsultationStep findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ConsultationStep[] findAll()
 *
 * @phpstan-method ConsultationStep[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ConsultationStepRepository extends AbstractStepRepository
{
    // fix error where a step is not bind to a project
    public function getAllStepsWithAProject()
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('pas')
            ->leftJoin('cs.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->andWhere('pas.project IS NOT NULL')
        ;

        return $qb->getQuery()->execute();
    }

    public function getByOpinionId(string $opinionId): ?ConsultationStep
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('p', 'pas')
            ->leftJoin('cs.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->leftJoin('cs.consultations', 'csc')
            ->innerJoin('csc.opinions', 'opinions')
            ->andWhere('opinions.id = :opinionId')
            ->setParameter('opinionId', $opinionId)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Get last open project steps.
     *
     * @param int $limit
     * @param int $offset
     *
     * @return array
     */
    public function getLastOpen($limit = 1, $offset = 0)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('p', 'pas', 't', 'pov')
            ->leftJoin('ps.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->leftJoin('p.themes', 't')
            ->leftJoin('p.cover', 'pov')
            ->andWhere(':now BETWEEN cs.startAt AND ps.endAt')
            ->setParameter('now', new \DateTime())
            ->groupBy('pas.project')
            ->addOrderBy('ps.endAt', 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        if ($offset) {
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * Get last future project steps.
     *
     * @param int $limit
     * @param int $offset
     *
     * @return array
     */
    public function getLastFuture($limit = 1, $offset = 0)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('p', 'pas', 't', 'pov')
            ->leftJoin('ps.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->leftJoin('p.themes', 't')
            ->leftJoin('p.cover', 'pov')
            ->andWhere(':now < ps.startAt')
            ->setParameter('now', new \DateTime())
            ->groupBy('pas.project')
            ->addOrderBy('ps.startAt', 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        if ($offset) {
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasRecentContributionsOrUpdatedUsers(string $consultationStepId, \DateTimeInterface $mostRecentFileModificationDate): bool
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'hasRecentContributionsOrUpdatedUsers', alias: 'hasRecentContributionsOrUpdatedUsers', type: 'boolean');

        $sql = '
            SELECT
                CASE
                    WHEN COUNT(op.id) > 0 OR COUNT(arg.id) > 0 OR COUNT(v.id) > 0 OR COUNT(r.id) > 0 OR COUNT(s.id) > 0 OR COUNT(u.id) > 0 THEN TRUE
                    ELSE FALSE
                END AS hasRecentContributionsOrUpdatedUsers
            FROM
                opinion op
            LEFT JOIN
                argument arg ON op.id = arg.opinion_id
            LEFT JOIN
                votes v ON op.id = v.opinion_id
            LEFT JOIN
                reporting r ON op.id = r.opinion_id
            LEFT JOIN
                source s ON op.id = s.opinion_id
            LEFT JOIN
                fos_user u ON op.author_id = u.id
            LEFT JOIN
                consultation c ON op.consultation_id = c.id
            WHERE
                c.step_id = :consultationStepId
                AND (
                    op.updated_at > :mostRecentFileModificationDate OR
                    arg.updated_at > :mostRecentFileModificationDate OR
                    v.updated_at > :mostRecentFileModificationDate OR
                    s.updated_at > :mostRecentFileModificationDate OR
                    u.updated_at > :mostRecentFileModificationDate
                )
    ';

        $query = $this->getEntityManager()->createNativeQuery(sql: $sql, rsm: $rsm);
        $query->setParameter(key: 'consultationStepId', value: $consultationStepId);
        $query->setParameter(key: 'mostRecentFileModificationDate', value: $mostRecentFileModificationDate->format(format: 'Y-m-d H:i:s'));

        if ($query->getSingleScalarResult() > 0) {
            return true;
        }

        return false;
    }

    /**
     * Get last closed project steps.
     *
     * @param int $limit
     * @param int $offset
     *
     * @return array
     */
    public function getLastClosed($limit = 1, $offset = 0)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('p', 'pas', 't', 'pov')
            ->leftJoin('ps.projectAbstractStep', 'pas')
            ->leftJoin('pas.project', 'p')
            ->leftJoin('p.themes', 't')
            ->leftJoin('p.cover', 'cov')
            ->andWhere(':now > ps.endAt')
            ->setParameter('now', new \DateTime())
            ->groupBy('pas.project')
            ->addOrderBy('ps.startAt', 'ASC')
        ;

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        if ($offset) {
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->execute();
    }

    public function findByOrganization(Organization $organization)
    {
        $qb = $this->createQueryBuilder(alias: 'cs')
            ->join(join: 'cs.projectAbstractStep', alias: 'pas')
            ->join(join: 'pas.project', alias: 'p')
            ->where(predicates: 'p.organizationOwner = :owner')
            ->setParameter(key: 'owner', value: $organization)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return iterable<ConsultationStep>
     */
    public function findAllConsultations(): iterable
    {
        return $this->createQueryBuilder(alias: 'cs')
            ->getQuery()
            ->toIterable()
        ;
    }

    protected function getIsEnabledQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 'cs')
            ->andWhere('cs.isEnabled = :isEnabled')
            ->setParameter(key: 'isEnabled', value: true)
        ;
    }
}
