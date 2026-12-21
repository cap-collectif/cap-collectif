<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

class CaptchaConstraint extends Constraint
{
    /** @var string */
    public $message = 'recaptcha.invalid';

    public function validatedBy()
    {
        return CaptchaValidator::class;
    }
}
