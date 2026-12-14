<?php

namespace Capco\AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class MultipleChoiceQuestionRepository extends EntityRepository
{
    public function findMultipleChoiceQuestionsByQuestionable(string $questionnableId)
    {
        $qb = $this->createQueryBuilder(alias: 'mcq');

        return $qb
            ->leftJoin(join: 'mcq.questionnaireAbstractQuestion', alias: 'qaq')
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb->expr()->eq(x: 'qaq.questionnaire', y: ':questionnableId'),
                        $qb->expr()->eq(x: 'qaq.proposalForm', y: ':questionnableId'),
                        $qb->expr()->eq(x: 'qaq.registrationForm', y: ':questionnableId')
                    )
            )
            ->setParameter(key: 'questionnableId', value: $questionnableId)
            ->getQuery()
            ->getResult()
        ;
    }
}
