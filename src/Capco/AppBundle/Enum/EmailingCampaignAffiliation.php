<?php

namespace Capco\AppBundle\Enum;

class EmailingCampaignAffiliation
{
    final public const OWNER = 'OWNER';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::OWNER];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
