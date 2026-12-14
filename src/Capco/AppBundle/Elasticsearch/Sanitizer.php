<?php

namespace Capco\AppBundle\Elasticsearch;

/**
 * Taken from here and adapted it (mainly added typehing and removed custom exception)
 * https://github.com/sspat/es-query-sanitizer.
 */
class Sanitizer
{
    /**
     * Escapes reserved characters in a string.
     */
    public static function escape(mixed $query, ?array $exclude = null): string
    {
        self::ensureString(variable: $query);

        $reservedCharacters = self::reservedCharacters(excludeCharacters: $exclude);

        return str_replace(search: array_keys(array: $reservedCharacters), replace: $reservedCharacters, subject: (string) $query);
    }

    /**
     * Checks if argument is a string.
     */
    protected static function ensureString(mixed $variable): void
    {
        if (\is_string(value: $variable)) {
            return;
        }

        throw new \RuntimeException(message: 'Query must be a string');
    }

    /**
     * Returns array of ElasticSearch reserved characters.
     * Characters can be excluded from the result by passing them in the $exclude argument.
     *
     * @param null|string[] $excludeCharacters
     *
     * @return string[]
     */
    protected static function reservedCharacters(?array $excludeCharacters = null): array
    {
        $reservedCharacters = self::prepareReservedCharacters();

        if (\is_array(value: $excludeCharacters)) {
            $reservedCharacters = self::excludeReservedCharacters(
                reservedCharacters: $reservedCharacters,
                excludeCharacters: $excludeCharacters
            );
        }

        return $reservedCharacters;
    }

    /**
     * Returns an array where the keys are the reserved characters/strings and the values are the
     * strings those characters/strings should be replaced/escaped with.
     *
     * @return string[]
     */
    protected static function prepareReservedCharacters(): array
    {
        $mappedValues = [];

        foreach (self::escapeWithSlashes() as $key => $reservedString) {
            $mappedValues[$key] = implode(separator: '', array: preg_filter(pattern: '/^/', replacement: '\\', subject: str_split(string: (string) $reservedString)));
        }

        return array_merge(
            array_combine(
                keys: self::escapeWithSlashes(),
                values: $mappedValues
            ),
            array_combine(
                keys: self::replaceWithSpace(),
                values: array_fill(start_index: 0, count: \count(value: self::replaceWithSpace()), value: '\ ')
            )
        );
    }

    /**
     * Returns array of reserved characters and strings each symbol of which should be escaped with a backslash.
     *
     * @return string[]
     */
    protected static function escapeWithSlashes(): array
    {
        return [
            '\\',
            '+',
            '-',
            '=',
            '&&',
            '||',
            '!',
            '(',
            ')',
            '{',
            '}',
            '[',
            ']',
            '^',
            '"',
            '~',
            '*',
            '?',
            ':',
            '/',
            'AND',
            'OR',
            'NOT',
            ' ',
        ];
    }

    /**
     * Returns array of reserved characters that should be replaced with a backslash-escaped space.
     * Such characters cannot be escaped in an ElasticSearch query string at all, so the only option is to remove them.
     *
     * @see https://www.elastic.co/guide/en/elasticsearch/reference/current/query-dsl-query-string-query.html#_reserved_characters
     *
     * @return string[]
     */
    protected static function replaceWithSpace(): array
    {
        return ['>', '<'];
    }

    /**
     * Excludes elements from the first array whose keys match an element in the second array.
     *
     * @param string[] $reservedCharacters
     * @param string[] $excludeCharacters
     *
     * @return string[]
     */
    protected static function excludeReservedCharacters(
        array $reservedCharacters,
        array $excludeCharacters
    ): array {
        return array_filter(
            array: $reservedCharacters,
            callback: fn ($reservedCharacter) => !\in_array(needle: $reservedCharacter, haystack: $excludeCharacters, strict: true),
            mode: \ARRAY_FILTER_USE_KEY
        );
    }
}
