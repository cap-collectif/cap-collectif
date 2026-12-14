<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class HasAuthorValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint)
    {
        if (method_exists(object_or_class: $value, method: 'getAuthor') && !$value->getAuthor()) {
            $path = method_exists(object_or_class: $value, method: 'getUser') && $value->getUser() ? 'user' : 'author';
            $this->context
                ->buildViolation(message: $constraint->message)
                ->atPath(path: $path)
                ->addViolation()
            ;
        }
    }
}
