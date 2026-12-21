<?php

namespace Capco\AppBundle\Enum;

use Capco\AppBundle\Security\RateLimiter;

class UpdateUserEmailErrorCode implements EnumType
{
    final public const SPECIFY_PASSWORD = 'SPECIFY_PASSWORD';
    final public const PASSWORD_NOT_VALID = 'PASSWORD_NOT_VALID';
    final public const ALREADY_USED_EMAIL = 'ALREADY_USED_EMAIL';
    final public const UNAUTHORIZED_EMAIL_DOMAIN = 'UNAUTHORIZED_EMAIL_DOMAIN';
    final public const RATE_LIMIT_REACHED = RateLimiter::LIMIT_REACHED;

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [
            self::SPECIFY_PASSWORD,
            self::PASSWORD_NOT_VALID,
            self::ALREADY_USED_EMAIL,
            self::UNAUTHORIZED_EMAIL_DOMAIN,
            self::RATE_LIMIT_REACHED,
        ];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
