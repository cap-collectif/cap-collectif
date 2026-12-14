<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\DistrictTranslation;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\Expr\Join;

class ProposalDistrictRepository extends EntityRepository implements SluggableRepositoryInterface
{
    public function getDistrictsWithProposalsCountForStep(CollectStep $step, $limit = null)
    {
        $qb = $this->createQueryBuilder(alias: 'd')
            ->addSelect(
                select: '(
                SELECT COUNT(p.id) as pCount
                FROM CapcoAppBundle:Proposal p
                LEFT JOIN p.proposalForm pf
                LEFT JOIN p.district pd
                WHERE pf.step = :step
                AND p.published = true
                AND pd.id = d.id
                AND p.trashedStatus IS NULL
                AND p.draft = false
            ) as value'
            )
            ->setParameter(key: 'step', value: $step)
            ->orderBy(sort: 'value', order: 'DESC')
        ;
        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function countAll(): int
    {
        $qb = $this->createQueryBuilder(alias: 'd')->select(select: 'COUNT(d.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findDistrictByName(string $name, ProposalForm $form): ?ProposalDistrict
    {
        $builder = $this->createQueryBuilder(alias: 'pd')
            ->join(join: DistrictTranslation::class, alias: 'dt', conditionType: Join::WITH, condition: 'dt.translatable = pd')
            ->where(predicates: 'dt.name = :name')
            ->andWhere('pd.form = :form')
            ->setParameter(key: 'name', value: $name)
            ->setParameter(key: 'form', value: $form)
            ->orderBy(sort: 'dt.name')
        ;

        return $builder->getQuery()->getOneOrNullResult();
    }

    public function getBySlug(string $slug): ?ProposalDistrict
    {
        $qb = $this->createQueryBuilder(alias: 'pd')
            ->leftJoin(join: 'pd.translations', alias: 'pdt')
            ->andWhere('pdt.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }
}
