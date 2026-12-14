<?php

namespace Capco\AppBundle\Mailer\Enum;

use Capco\AppBundle\Mailer\Exception\MailerLogicException;

class EmailingCampaignInternalList
{
    final public const REGISTERED = 'REGISTERED';

    final public const ALL = [self::REGISTERED];

    public static function isValid(string $value): bool
    {
        return \in_array(needle: $value, haystack: self::ALL, strict: true);
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::ALL);
    }

    public static function checkIsValid(string $value): void
    {
        if (!self::isValid(value: $value)) {
            throw new MailerLogicException(message: sprintf('%s is not a valid emailing campaign internal list', $value));
        }
    }
}
