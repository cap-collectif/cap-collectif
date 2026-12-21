<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Steps\DebateStep;

/**
 * @method null|DebateStep find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateStep findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateStep[] findAll()
 *
 * @phpstan-method DebateStep[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateStepRepository extends AbstractStepRepository {}
