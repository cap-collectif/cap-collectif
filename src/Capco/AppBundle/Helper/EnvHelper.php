<?php

namespace Capco\AppBundle\Helper;

/**
 * Class EnvHelper.
 *
 * Many things of this helper comes from Laravel.
 */
class EnvHelper
{
    /**
     * Gets the value of an environment variable. Supports boolean, empty and null.
     *
     * @return mixed
     */
    public static function get(string $key)
    {
        $value = getenv(name: $key);

        if (false === $value) {
            return $value instanceof \Closure ? $value() : $value;
        }

        switch (strtolower(string: $value)) {
            case 'true':
            case '(true)':
                return true;

            case 'false':
            case '(false)':
                return false;

            case 'empty':
            case '(empty)':
                return '';

            case 'null':
            case '(null)':
                return;
        }

        if (\strlen(string: $value) > 1 && self::startsWith(haystack: $value, needles: '"') && self::endsWith(haystack: $value, needles: '"')) {
            return substr(string: $value, offset: 1, length: -1);
        }

        return $value;
    }

    /**
     * Determine if a given string starts with a given substring.
     *
     * @param array|string $needles
     */
    private static function startsWith(string $haystack, $needles): bool
    {
        foreach ((array) $needles as $needle) {
            if ('' !== $needle && str_starts_with(haystack: $haystack, needle: (string) $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if a given string ends with a given substring.
     *
     * @param array|string $needles
     */
    private static function endsWith(string $haystack, $needles): bool
    {
        foreach ((array) $needles as $needle) {
            if (str_ends_with(haystack: $haystack, needle: (string) $needle)) {
                return true;
            }
        }

        return false;
    }
}
