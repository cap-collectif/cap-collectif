<?php

namespace Capco\AppBundle\Enum;

final class VoteType implements EnumType
{
    public const DISABLED = 0;
    public const SIMPLE = 1;
    public const BUDGET = 2;

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return non-empty-list<int>
     */
    public static function getAvailableTypes(): array
    {
        return [self::DISABLED, self::SIMPLE, self::BUDGET];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
