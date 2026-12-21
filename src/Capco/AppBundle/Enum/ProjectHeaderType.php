<?php

namespace Capco\AppBundle\Enum;

class ProjectHeaderType implements EnumType
{
    final public const THUMBNAIL = 'thumbnail';
    final public const FULL_WIDTH = 'full_width';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::THUMBNAIL, self::FULL_WIDTH];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
