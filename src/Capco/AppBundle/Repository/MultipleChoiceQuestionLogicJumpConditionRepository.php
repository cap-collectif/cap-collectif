<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\MultipleChoiceQuestionLogicJumpCondition;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|MultipleChoiceQuestionLogicJumpCondition find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|MultipleChoiceQuestionLogicJumpCondition findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method MultipleChoiceQuestionLogicJumpCondition[] findAll()
 *
 * @phpstan-method MultipleChoiceQuestionLogicJumpCondition[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class MultipleChoiceQuestionLogicJumpConditionRepository extends EntityRepository {}
