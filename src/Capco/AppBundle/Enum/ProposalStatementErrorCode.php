<?php

namespace Capco\AppBundle\Enum;

class ProposalStatementErrorCode implements EnumType
{
    final public const NON_EXISTING_PROPOSAL = 'NON_EXISTING_PROPOSAL';
    final public const NOT_ASSIGNED_PROPOSAL = 'NOT_ASSIGNED_PROPOSAL';
    final public const PROPOSAL_AUTHOR_HAS_NO_EMAIL = 'PROPOSAL_AUTHOR_HAS_NO_EMAIL';
    final public const DECISION_ALREADY_GIVEN = 'DECISION_ALREADY_GIVEN';
    final public const NON_EXISTING_ASSESSMENT = 'NON_EXISTING_ASSESSMENT';
    final public const NON_EXISTING_ANALYSIS = 'NON_EXISTING_ANALYSIS';
    final public const INTERNAL_ERROR = 'INTERNAL_ERROR';
    final public const DECISION_REQUIRED = 'DECISION_REQUIRED';
    final public const REFUSED_REASON_REQUIRED = 'REFUSED_REASON_REQUIRED';
    final public const INVALID_FORM = 'INVALID_FORM';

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
            self::NON_EXISTING_PROPOSAL,
            self::NOT_ASSIGNED_PROPOSAL,
            self::PROPOSAL_AUTHOR_HAS_NO_EMAIL,
            self::DECISION_ALREADY_GIVEN,
            self::NON_EXISTING_ASSESSMENT,
            self::INTERNAL_ERROR,
            self::DECISION_REQUIRED,
            self::REFUSED_REASON_REQUIRED,
            self::NON_EXISTING_ANALYSIS,
            self::INVALID_FORM,
        ];
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }
}
