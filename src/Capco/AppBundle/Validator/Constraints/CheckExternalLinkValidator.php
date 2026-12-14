<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckExternalLinkValidator extends ConstraintValidator
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function validate($value, Constraint $constraint)
    {
        $host = $this->router->getContext()->getHost();
        if (!isset($value) || strpos(haystack: (string) $value, needle: $host)) {
            $this->context
                ->buildViolation(message: 'available-external-link-required')
                ->atPath(path: 'externalLink')
                ->addViolation()
            ;
        }
    }
}
