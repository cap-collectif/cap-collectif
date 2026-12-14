<?php

namespace Capco\AppBundle\Generator\CSV;

use Symfony\Component\HttpFoundation\Response;

abstract class AbstractCSVResponseGenerator
{
    final public const FRENCH_SEPARATOR = ';';
    final public const COMMA_SEPARATOR = ',';
    final public const SPACE_SEPARATOR = ' ';
    final public const SEPARATORS = [
        self::FRENCH_SEPARATOR,
        self::COMMA_SEPARATOR,
        self::SPACE_SEPARATOR,
    ];

    protected static function generate(
        array $headers,
        array $data,
        string $separator = self::FRENCH_SEPARATOR
    ): Response {
        $rows = [];

        $rows[] = self::createLine(row: $headers, separator: $separator);

        foreach ($data as $datum) {
            $rows[] = self::createLine(row: $datum, separator: $separator);
        }

        $response = new Response(content: implode(separator: "\n", array: $rows));
        $response->headers->set(key: 'Content-Type', values: 'text/csv');

        return $response;
    }

    private static function createLine(
        array $row,
        string $separator = self::FRENCH_SEPARATOR
    ): string {
        $protectedRow = [];
        foreach ($row as $cell) {
            $protectedRow[] = self::protectCell(cell: $cell);
        }

        return implode(separator: $separator, array: $protectedRow);
    }

    private static function protectCell(string $cell): string
    {
        $cell = str_replace(search: ["\n", "\r"], replace: ' ', subject: $cell);
        foreach (self::SEPARATORS as $s) {
            if (strpos(haystack: $cell, needle: $s)) {
                return '"' . $cell . '"';
            }
        }

        return $cell;
    }
}
