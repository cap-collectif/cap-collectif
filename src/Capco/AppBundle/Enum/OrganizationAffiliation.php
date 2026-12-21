<?php

namespace Capco\AppBundle\Enum;

class OrganizationAffiliation
{
    final public const ADMIN = 'admin';
    final public const USER = 'user';

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::ADMIN, self::USER];
    }

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
