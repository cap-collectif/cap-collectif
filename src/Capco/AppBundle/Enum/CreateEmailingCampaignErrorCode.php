<?php

namespace Capco\AppBundle\Enum;

class CreateEmailingCampaignErrorCode implements EnumType
{
    final public const ID_NOT_FOUND_MAILING_LIST = 'ID_NOT_FOUND_MAILING_LIST';
    final public const ID_NOT_FOUND_GROUP = 'ID_NOT_FOUND_GROUP';
    final public const ID_NOT_FOUND_PROJECT = 'ID_NOT_FOUND_PROJECT';
    final public const DOUBLE_LIST = 'DOUBLE_LIST';
    public const ALL = [
        self::ID_NOT_FOUND_MAILING_LIST,
        self::ID_NOT_FOUND_GROUP,
        self::ID_NOT_FOUND_PROJECT,
        self::DOUBLE_LIST,
    ];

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
