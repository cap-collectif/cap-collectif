<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Encoder\DebateAnonymousParticipationHashEncoder;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class CheckDebateAnonymousParticipationHashValidator extends ConstraintValidator
{
    public function __construct(
        private readonly DebateAnonymousParticipationHashEncoder $encoder
    ) {}

    public function validate($value, Constraint $constraint)
    {
        if (!$constraint instanceof CheckDebateAnonymousParticipationHashConstraint) {
            throw new UnexpectedTypeException(value: $constraint, expectedType: CheckDebateAnonymousParticipationHashConstraint::class);
        }

        if (!\is_string(value: $value)) {
            throw new UnexpectedValueException(value: $value, expectedType: 'string');
        }

        if (empty($value)) {
            $this->buildViolation(constraint: $constraint);
        }

        try {
            $decoded = $this->encoder->decode(hash: $value);
            if (!\is_string(value: $decoded->getToken()) || empty($decoded->getToken())) {
                $this->buildViolation(constraint: $constraint);
            }
        } catch (\Exception) {
            $this->buildViolation(constraint: $constraint);
        }
    }

    private function buildViolation(Constraint $constraint): void
    {
        $this->context->buildViolation(message: $constraint->message)->addViolation();
    }
}
