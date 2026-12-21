<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Doctrine\ORM\EntityRepository;

/**
 * @phpstan-method null|SimpleQuestion findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method null|SimpleQuestion find($id, $lockMode = null, $lockVersion = null)
 */
class SimpleQuestionRepository extends EntityRepository {}
