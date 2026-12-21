<?php

namespace Capco\AppBundle\Entity\Steps;

use Capco\AppBundle\Traits\TimelessStepTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Class OtherStep.
 *
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\OtherStepRepository")
 */
class OtherStep extends AbstractStep
{
    use TimelessStepTrait;

    final public const TYPE = 'other';

    /**
     * @return string
     */
    public function getType()
    {
        return self::TYPE;
    }

    public function isOtherStep(): bool
    {
        return true;
    }
}
