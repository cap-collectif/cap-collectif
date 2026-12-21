<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class HasResponsesToRequiredQuestions extends Constraint
{
    /** @var string */
    public $message = 'global.missing_required_responses';

    /** @var string */
    public $formField = '';

    public function validatedBy(): string
    {
        return static::class . 'Validator';
    }

    public function getTargets()
    {
        return self::CLASS_CONSTRAINT;
    }
}
