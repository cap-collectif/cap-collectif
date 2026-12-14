<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckMapCenterValidator extends ConstraintValidator
{
    public function validate($string, Constraint $constraint)
    {
        if (null === $string) {
            return;
        }
        $decoded = json_decode(json: (string) $string, associative: true);
        if (
            $decoded
            && isset($decoded[0])
            && \is_array(value: $decoded[0])
            && self::isValidMapCenter(address: $decoded[0])
        ) {
            return;
        }

        $this->context->buildViolation(message: $constraint->message)->addViolation();
    }

    public static function isValidMapCenter(array $address): bool
    {
        return isset($address['geometry'])
            && isset($address['geometry']['location_type'])
            && \is_string(value: $address['geometry']['location_type'])
            && isset($address['geometry']['location'], $address['geometry']['location']['lat'])
            && is_numeric(value: $address['geometry']['location']['lat'])
            && isset($address['geometry']['location']['lng'])
            && is_numeric(value: $address['geometry']['location']['lng']);
    }
}
