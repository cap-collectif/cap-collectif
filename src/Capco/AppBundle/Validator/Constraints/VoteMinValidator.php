<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class VoteMinValidator extends ConstraintValidator
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function validate($form, Constraint $constraint)
    {
        $max = $form->getVotesLimit();
        if ($this->toggleManager->isActive(name: 'votes_min')) {
            $min = $form->getVotesMin();
            if (null !== $min) {
                if ($min < 1) {
                    $this->context
                        ->buildViolation(message: $constraint->messageMin1)
                        ->atPath(path: 'votesMin')
                        ->addViolation()
                    ;
                }
                if (null !== $max && $max < $min) {
                    $this->context
                        ->buildViolation(message: $constraint->message)
                        ->atPath(path: 'votesLimit')
                        ->addViolation()
                    ;
                }
            }
        }
        if (null !== $max && $max < 1) {
            $this->context
                ->buildViolation(message: $constraint->messageMax1)
                ->atPath(path: 'votesLimit')
                ->addViolation()
            ;
        }
    }
}
