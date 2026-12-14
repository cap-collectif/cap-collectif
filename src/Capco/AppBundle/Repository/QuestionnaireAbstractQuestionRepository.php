<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class QuestionnaireAbstractQuestionRepository extends EntityRepository
{
    public function getCurrentMaxPositionForQuestionnaire(string $id): int
    {
        $qb = $this->createQueryBuilder(alias: 'n');
        $qb->select(select: 'COALESCE(MAX(n.position),0)')
            ->where(predicates: 'n.questionnaire = :questionnaire')
            ->setParameter(key: 'questionnaire', value: $id)
        ;
        $query = $qb->getQuery();
        $query->useQueryCache(bool: false);
        $query->useResultCache(useCache: false);

        return $query->getSingleScalarResult();
    }

    public function getCurrentMaxPositionForRegistrationForm(string $id): int
    {
        $qb = $this->createQueryBuilder(alias: 'qaq');
        $qb->select(select: 'COALESCE(MAX(qaq.position),0)')
            ->where(predicates: 'qaq.registrationForm = :registrationForm')
            ->setParameter(key: 'registrationForm', value: $id)
        ;
        $query = $qb->getQuery();
        $query->useQueryCache(bool: false);
        $query->useResultCache(useCache: false);

        return $query->getSingleScalarResult();
    }

    public function getCurrentMaxPositionForProposalForm(string $id): int
    {
        $qb = $this->createQueryBuilder(alias: 'qaq');
        $qb->select(select: 'COALESCE(MAX(qaq.position),0)')
            ->where(predicates: 'qaq.proposalForm = :proposalForm')
            ->setParameter(key: 'proposalForm', value: $id)
        ;
        $query = $qb->getQuery();
        $query->useQueryCache(bool: false);
        $query->useResultCache(useCache: false);

        return $query->getSingleScalarResult();
    }
}
