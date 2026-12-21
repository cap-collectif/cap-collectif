<?php

namespace Capco\AppBundle\Enum;

class CreateMailingListErrorCode implements EnumType
{
    final public const ID_NOT_FOUND_USER = 'ID_NOT_FOUND_USER';
    final public const ID_NOT_FOUND_PROJECT = 'ID_NOT_FOUND_PROJECT';
    final public const EMPTY_USERS = 'EMPTY_USERS';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::ID_NOT_FOUND_USER, self::ID_NOT_FOUND_PROJECT, self::EMPTY_USERS];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
