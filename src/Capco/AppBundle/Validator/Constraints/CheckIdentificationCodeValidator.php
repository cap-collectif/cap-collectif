<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Repository\Security\UserIdentificationCodeRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckIdentificationCodeValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserIdentificationCodeRepository $codeRepository
    ) {}

    public function validate($userIdentificationCode, Constraint $constraint)
    {
        if (!$userIdentificationCode) {
            return;
        }

        $code = $this->codeRepository->findCodeUsedOrNot(code: $userIdentificationCode->getIdentificationCode());

        if (!$code) {
            $this->context->buildViolation(message: $constraint->message)->addViolation();

            return;
        }

        if (!empty($code['isUsedByUser']) || !empty($code['isUsedByParticipant'])) {
            $this->context->buildViolation(message: $constraint->messageUsed)->addViolation();
        }
    }
}
