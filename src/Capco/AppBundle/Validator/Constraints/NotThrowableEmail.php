<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class NotThrowableEmail extends Constraint
{
    /** @var string */
    public $message = 'email.throwable';

    public function validatedBy(): string
    {
        return NotThrowableEmailValidator::class;
    }
}
