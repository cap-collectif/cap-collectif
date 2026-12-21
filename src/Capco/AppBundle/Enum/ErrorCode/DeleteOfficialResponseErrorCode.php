<?php

namespace Capco\AppBundle\Enum\ErrorCode;

use Capco\AppBundle\Enum\EnumType;

class DeleteOfficialResponseErrorCode implements EnumType
{
    final public const ID_NOT_FOUND = 'ID_NOT_FOUND';

    final public const ALL = [self::ID_NOT_FOUND];

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::ALL, strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return self::ALL;
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::ALL);
    }
}
