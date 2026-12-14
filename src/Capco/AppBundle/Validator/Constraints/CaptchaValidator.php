<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Security\CaptchaChecker;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CaptchaValidator extends ConstraintValidator
{
    public function __construct(
        protected RequestGuesserInterface $requestGuesser,
        protected Manager $toggle,
        protected CaptchaChecker $captchaChecker,
        protected bool $enabled = true
    ) {}

    public function validate($value, Constraint $constraint)
    {
        if (!$this->enabled || !$this->toggle->isActive(name: 'captcha')) {
            return;
        }

        $ip = $this->requestGuesser->getClientIp();
        if (!$this->captchaChecker->__invoke(captcha: $value, ip: $ip)) {
            $this->context->buildViolation(message: $constraint->message)->addViolation();
        }
    }
}
