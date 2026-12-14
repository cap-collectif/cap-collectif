<?php

namespace Capco\AppBundle\Enum;

use GraphQL\Error\UserError;

class ForOrAgainstType
{
    final public const AGAINST = 'AGAINST';
    final public const FOR = 'FOR';

    final public const ALL = [self::AGAINST, self::FOR];

    public static function isValid(string $value): bool
    {
        return \in_array(needle: $value, haystack: self::ALL, strict: true);
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::ALL);
    }

    public static function checkIsValid(string $value): void
    {
        if (!self::isValid(value: $value)) {
            throw new UserError(message: "either FOR or AGAINST, not {$value}");
        }
    }
}
