<?php

namespace Capco\AppBundle\Enum;

class StepDisplayType implements EnumType
{
    final public const BULLETTED_LIST = 'bulleted_list';
    final public const NUMBERED_LIST = 'numbered_list';

    public static function isValid(mixed $value): bool
    {
        return \is_string(value: $value) && \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return array<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::BULLETTED_LIST, self::NUMBERED_LIST];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
