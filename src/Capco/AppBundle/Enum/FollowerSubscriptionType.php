<?php

namespace Capco\AppBundle\Enum;

final class FollowerSubscriptionType implements EnumType
{
    public const ALL = 'ALL';
    public const ESSENTIAL = 'ESSENTIAL';
    public const MINIMAL = 'MINIMAL';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return non-empty-list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::ALL, self::ESSENTIAL, self::MINIMAL];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
