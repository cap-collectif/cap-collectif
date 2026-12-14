<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Entity\EmailDomain;
use Capco\AppBundle\Repository\RegistrationFormRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckEmailDomainValidator extends ConstraintValidator
{
    public function __construct(
        private readonly Manager $toggleManager,
        private readonly RegistrationFormRepository $registrationFormRepo
    ) {}

    public function validate($email, Constraint $constraint)
    {
        if (null === $email || '' === $email) {
            return;
        }

        if (!$this->toggleManager->isActive(name: 'restrict_registration_via_email_domain')) {
            return;
        }

        $form = $this->registrationFormRepo->findCurrent();
        $availableDomains = $form->getDomains()->map(func: fn (EmailDomain $element) => $element->getValue());

        [$local, $domain] = explode(separator: '@', string: (string) $email);
        if ($availableDomains->contains(element: $domain)) {
            return;
        }

        $this->context->buildViolation(message: $constraint->message)->addViolation();
    }
}
