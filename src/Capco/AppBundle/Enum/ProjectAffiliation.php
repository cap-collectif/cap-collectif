<?php

namespace Capco\AppBundle\Enum;

class ProjectAffiliation implements EnumType
{
    final public const OWNER = 'OWNER';
    final public const AUTHOR = 'AUTHOR';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::OWNER, self::AUTHOR];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
