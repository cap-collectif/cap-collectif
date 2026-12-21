<?php

namespace Capco\AppBundle\Enum;

final class ProposalsState implements EnumType
{
    public const ALL = 'all';
    public const PUBLISHED = 'published';
    public const TRASHED = 'trashed';
    public const DRAFT = 'draft';
    public const ARCHIVED = 'archived';
    public const TO_MODERATE = 'to_moderate';

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return non-empty-list<string>
     */
    public static function getAvailableTypes(): array
    {
        return [self::ALL, self::PUBLISHED, self::TRASHED, self::DRAFT, self::ARCHIVED, self::TO_MODERATE];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
