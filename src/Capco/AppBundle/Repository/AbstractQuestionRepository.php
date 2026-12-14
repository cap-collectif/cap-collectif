<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

class AbstractQuestionRepository extends EntityRepository
{
    public function findByProposalForm(
        ProposalForm $form,
        ?array $sort = ['field' => 'position', 'direction' => 'ASC']
    ): iterable {
        [$field, $direction] = [$sort['field'], $sort['direction']];
        $qb = $this->createQueryBuilder(alias: 'aq');

        return $qb
            ->leftJoin(join: 'aq.questionnaireAbstractQuestion', alias: 'qaq')
            ->andWhere($qb->expr()->eq(x: 'qaq.proposalForm', y: ':proposalForm'))
            ->setParameter(key: 'proposalForm', value: $form)
            ->addOrderBy(sort: "qaq.{$field}", order: $direction)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByQuestionnaire(
        Questionnaire $questionnaire,
        ?array $sort = ['field' => 'position', 'direction' => 'ASC']
    ): iterable {
        [$field, $direction] = [$sort['field'], $sort['direction']];
        $qb = $this->createQueryBuilder(alias: 'aq');

        return $qb
            ->leftJoin(join: 'aq.questionnaireAbstractQuestion', alias: 'qaq')
            ->andWhere($qb->expr()->eq(x: 'qaq.questionnaire', y: ':questionnaire'))
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->addOrderBy(sort: "qaq.{$field}", order: $direction)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findOneByQuestionnaireAndTitle(Questionnaire $questionnaire, string $questionTitle): AbstractQuestion
    {
        $qb = $this->createQueryBuilder(alias: 'aq')
            ->join(join: 'aq.questionnaireAbstractQuestion', alias: 'qaq')
            ->where(predicates: 'qaq.questionnaire = :questionnaire')
            ->andWhere('aq.title = :title')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'title', value: $questionTitle)
        ;

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * @return array<AbstractQuestion>
     */
    public function findWithJumpsOrWithAlwaysJumpDestinationByQuestionnaire(Questionnaire $questionnaire): array
    {
        $qb = $this->findWithJumpsOrWithAlwaysJumpDestinationQueryBuilder()
            ->andWhere('qaq.questionnaire = :questionnaire')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<AbstractQuestion>
     */
    public function findWithJumpsOrWithAlwaysJumpDestinationByForm(ProposalForm $form): array
    {
        $qb = $this->findWithJumpsOrWithAlwaysJumpDestinationQueryBuilder()
            ->andWhere('qaq.proposalForm = :form')
            ->setParameter(key: 'form', value: $form)
        ;

        return $qb->getQuery()->getResult();
    }

    private function findWithJumpsOrWithAlwaysJumpDestinationQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'aq')
            ->join(join: 'aq.questionnaireAbstractQuestion', alias: 'qaq')
            ->leftJoin(join: 'aq.jumps', alias: 'j')
            ->where(predicates: 'j.id IS NOT NULL OR aq.alwaysJumpDestinationQuestion IS NOT NULL')
        ;
    }
}
