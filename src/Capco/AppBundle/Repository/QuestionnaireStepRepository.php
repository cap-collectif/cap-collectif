<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Steps\QuestionnaireStep;

/**
 * @method null|QuestionnaireStep find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|QuestionnaireStep findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method QuestionnaireStep[] findAll()
 *
 * @phpstan-method QuestionnaireStep[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null) */
class QuestionnaireStepRepository extends AbstractStepRepository
{
    /**
     * @return QuestionnaireStep[]
     */
    public function findAllNotEmpty(): array
    {
        $qb = $this->createQueryBuilder(alias: 'qs')
            ->select('qs', 'q', 'questions')
            ->join(join: 'qs.questionnaire', alias: 'q')
            ->innerJoin(join: 'q.questions', alias: 'questions')
        ;

        return $qb->getQuery()->getResult();
    }
}
