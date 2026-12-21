<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class VoteMin extends Constraint
{
    /** @var string */
    public $message = 'maximum-vote-must-be-higher-than-minimum';

    /** @var string */
    public $messageMax1 = 'maximum-vote-must-be-greater-than-or-equal';

    /** @var string */
    public $messageMin1 = 'minimum-vote-must-be-greater-than-or-equal';

    public function validatedBy()
    {
        return static::class . 'Validator';
    }

    public function getTargets()
    {
        return self::CLASS_CONSTRAINT;
    }
}
