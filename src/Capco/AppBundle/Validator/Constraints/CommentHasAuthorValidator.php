<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CommentHasAuthorValidator extends ConstraintValidator
{
    public function validate($protocol, Constraint $constraint)
    {
        if (
            (null === $protocol->getAuthorName() || null === $protocol->getAuthorEmail())
            && null === $protocol->getAuthor()
        ) {
            $this->context
                ->buildViolation(message: $constraint->message)
                ->atPath(path: 'authorName')
                ->addViolation()
            ;
        }
    }
}
