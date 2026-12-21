<?php

namespace Capco\AppBundle\Enum;

final class AvailableSso implements EnumType
{
    public const FRANCE_CONNECT = 'FRANCE_CONNECT';
    public const FACEBOOK = 'FACEBOOK';
    public const SsoList = [
        self::FACEBOOK => 'Facebook',
        self::FRANCE_CONNECT => 'FranceConnect',
    ];

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return non-empty-list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::FRANCE_CONNECT, self::FACEBOOK];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
