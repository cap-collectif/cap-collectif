<?php

namespace Capco\AppBundle\SiteParameter;

/**
 * Choices of the `global.timezone` site parameter, shared by the Sonata form and the Admin Next page.
 *
 * Keys are the labels displayed to the admin (timezone identifier), values are the stored values
 * (formatted name followed by the current GMT offset), as the Sonata ChoiceType has always stored them.
 */
final class TimezoneChoices
{
    /**
     * @return array<string, string> the stored values indexed by label
     */
    public static function getChoices(): array
    {
        $choices = [];

        foreach (\DateTimeZone::listIdentifiers(timezoneGroup: \DateTimeZone::ALL) as $zone) {
            if ('UTC' === $zone) {
                continue;
            }

            $choices[$zone] = sprintf(
                '%s (GMT%s)',
                self::formatTimezoneName(name: $zone),
                (new \DateTime(datetime: 'now', timezone: new \DateTimeZone(timezone: $zone)))->format(format: 'P')
            );
        }

        return $choices;
    }

    public static function isValidValue(string $value): bool
    {
        return \in_array(needle: $value, haystack: self::getChoices(), strict: true);
    }

    private static function formatTimezoneName(string $name): string
    {
        return str_replace(search: ['_', 'St '], replace: [' ', 'St. '], subject: $name);
    }
}
