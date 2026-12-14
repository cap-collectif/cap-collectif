<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckPhoneNumberValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$value) {
            return;
        }
        $this->validateNumberLength(phone: $value, constraint: $constraint);
        $this->validateMobilePhoneNumber(phone: $value, constraint: $constraint);
    }

    private function validateNumberLength(string $phone, Constraint $constraint): void
    {
        $phoneMaxLength = 12; // +33 and 9 digits
        if (\strlen(string: $phone) !== $phoneMaxLength) {
            $this->context->buildViolation(message: $constraint->invalidLength)->addViolation();
        }
    }

    private function validateMobilePhoneNumber(string $phone, Constraint $constraint): void
    {
        if (!preg_match(pattern: '/^\+33[67]/', subject: $phone)) {
            $this->context->buildViolation(message: $constraint->mobilePhone)->addViolation();
        }
    }
}
