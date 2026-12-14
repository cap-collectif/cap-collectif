<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckGeoJsonValidator extends ConstraintValidator
{
    public function validate($geoJson, Constraint $constraint)
    {
        if (null === $geoJson) {
            return;
        }
        $decoded = json_decode(json: (string) $geoJson);
        if ($decoded && self::isValidGeoJson(geoJson: $decoded)) {
            return;
        }

        $this->context->buildViolation(message: $constraint->message)->addViolation();
    }

    public static function isValidGeoJson($geoJson): bool
    {
        return self::isValidFeatureCollection(featureCollection: $geoJson) || self::isValidFeature(feature: $geoJson);
    }

    private static function isValidFeatureCollection($featureCollection): bool
    {
        if (
            !isset($featureCollection->type)
            || !isset($featureCollection->features)
            || 'FeatureCollection' !== $featureCollection->type
            || !\is_array(value: $featureCollection->features)
            || empty($featureCollection->features)
        ) {
            return false;
        }
        foreach ($featureCollection->features as $feature) {
            if (!self::isValidFeature(feature: $feature)) {
                return false;
            }
        }

        return true;
    }

    private static function isValidFeature($feature): bool
    {
        return isset($feature->type)
            && isset($feature->geometry)
            && 'Feature' === $feature->type
            && self::isValidGeometryType(geometry: $feature->geometry);
    }

    private static function isValidGeometryType($geometry): bool
    {
        if (!isset($geometry->type) || !isset($geometry->coordinates)) {
            return false;
        }

        return match ($geometry->type) {
            'Point' => self::isValidPoint(point: $geometry),
            'LineString' => self::isValidLineString(lineString: $geometry),
            'Polygon' => self::isValidPolygon(polygon: $geometry),
            'MultiPoint' => self::isValidMultiPoint(multiPoint: $geometry),
            'MultiLineString' => self::isValidMultiLineString(multiLineString: $geometry),
            'MultiPolygon' => self::isValidMultiPolygon(multiPolygon: $geometry),
            default => false,
        };
    }

    private static function isValidPoint($point): bool
    {
        return self::isValidCoordinates(coordinates: $point->coordinates);
    }

    private static function isValidLineString($lineString): bool
    {
        return self::isValidArrayOfSomething(
            arrayOfSomething: $lineString->coordinates,
            validator: fn ($coordinates) => self::isValidCoordinates(coordinates: $coordinates)
        );
    }

    private static function isValidPolygon($polygon): bool
    {
        return self::isValidArrayOfSomething(
            arrayOfSomething: $polygon->coordinates,
            validator: fn ($arrayOfCoordinates) => self::isValidArrayOfSomething(arrayOfSomething: $arrayOfCoordinates, validator: fn ($coordinates) => self::isValidCoordinates(coordinates: $coordinates))
        );
    }

    private static function isValidMultiPoint($multiPoint): bool
    {
        return self::isValidArrayOfSomething(
            arrayOfSomething: $multiPoint->coordinates,
            validator: fn ($coordinates) => self::isValidCoordinates(coordinates: $coordinates)
        );
    }

    private static function isValidMultiLineString($multiLineString): bool
    {
        return self::isValidArrayOfSomething(
            arrayOfSomething: $multiLineString->coordinates,
            validator: fn ($arrayOfCoordinates) => self::isValidArrayOfSomething(arrayOfSomething: $arrayOfCoordinates, validator: fn ($coordinates) => self::isValidCoordinates(coordinates: $coordinates))
        );
    }

    private static function isValidMultiPolygon($multiPolygon): bool
    {
        return self::isValidArrayOfSomething(
            arrayOfSomething: $multiPolygon->coordinates,
            validator: fn ($arrayOfArrayOfCoordinates) => self::isValidArrayOfSomething(arrayOfSomething: $arrayOfArrayOfCoordinates, validator: fn ($arrayOfCoordinates) => self::isValidArrayOfSomething(arrayOfSomething: $arrayOfCoordinates, validator: fn ($coordinates) => self::isValidCoordinates(coordinates: $coordinates)))
        );
    }

    private static function isValidArrayOfSomething($arrayOfSomething, callable $validator): bool
    {
        if (!self::isValidAndNotEmptyArray(array: $arrayOfSomething)) {
            return false;
        }
        foreach ($arrayOfSomething as $something) {
            if (!$validator($something)) {
                return false;
            }
        }

        return true;
    }

    private static function isValidAndNotEmptyArray($array): bool
    {
        return \is_array(value: $array) && !empty($array);
    }

    private static function isValidCoordinates($coordinates): bool
    {
        return \is_array(value: $coordinates)
            && 2 <= \count(value: $coordinates)
            && is_numeric(value: $coordinates[0])
            && is_numeric(value: $coordinates[1]);
    }
}
