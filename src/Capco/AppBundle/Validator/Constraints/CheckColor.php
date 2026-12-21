<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class CheckColor extends Constraint
{
    /** @var string */
    public $message = 'color-not-valid';

    public function validatedBy()
    {
        return CheckColorValidator::class;
    }
}
