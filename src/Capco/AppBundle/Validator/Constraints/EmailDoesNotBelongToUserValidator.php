<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class EmailDoesNotBelongToUserValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function validate($value, Constraint $constraint)
    {
        if (null !== $value->getEmail()) {
            $user = $this->userRepository->findOneByCanonicalEmail(email: $value->getEmail());
            if (null !== $user) {
                $this->context
                    ->buildViolation(message: $constraint->message)
                    ->atPath(path: 'email')
                    ->addViolation()
                ;
            }
        }
    }
}
