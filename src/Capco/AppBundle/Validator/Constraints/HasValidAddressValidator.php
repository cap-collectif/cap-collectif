<?php

namespace Capco\AppBundle\Validator\Constraints;

use Geocoder\Provider\GoogleMaps\GoogleMaps;
use Geocoder\Query\GeocodeQuery;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class HasValidAddressValidator extends ConstraintValidator
{
    public function __construct(
        private readonly GoogleMaps $geocoder,
        private readonly LoggerInterface $logger
    ) {}

    public function validate($object, Constraint $constraint): bool
    {
        if (empty($object->getCity())) {
            $object->setLat(null);
            $object->setLng(null);

            return true;
        }

        $address = !empty($object->getAddress()) ? $object->getAddress() . ', ' : '';
        $address .= !empty($object->getZipCode()) ? $object->getZipCode() . ' ' : '';
        $address .= !empty($object->getCity()) ? $object->getCity() . ', ' : '';
        $address .= !empty($object->getCountry()) ? $object->getCountry() : '';

        $address = rtrim(string: $address, characters: ', ');
        $address = trim(string: $address);

        try {
            $coordinates = $this->geocoder
                ->geocodeQuery(query: GeocodeQuery::create(text: $address))
                ->first()
                ->getCoordinates()
            ;
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());
            $coordinates = false;
        }

        if (false !== $coordinates) {
            $object->setLat($coordinates->getLatitude());
            $object->setLng($coordinates->getLongitude());
        } else {
            $this->context
                ->buildViolation(message: $constraint->message)
                ->atPath(path: 'address')
                ->addViolation()
            ;
            $this->context
                ->buildViolation(message: '')
                ->atPath(path: 'zipCode')
                ->addViolation()
            ;
            $this->context
                ->buildViolation(message: '')
                ->atPath(path: 'city')
                ->addViolation()
            ;
            $this->context
                ->buildViolation(message: '')
                ->atPath(path: 'country')
                ->addViolation()
            ;

            $object->setLat(null);
            $object->setLng(null);

            return false;
        }

        return true;
    }
}
