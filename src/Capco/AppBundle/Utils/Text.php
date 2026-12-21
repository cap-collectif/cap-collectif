<?php

namespace Capco\AppBundle\Utils;

final class Text
{
    public static function startsWith(string $haystack, string $needle): bool
    {
        // search backwards starting from haystack length characters from the end
        return '' === $needle || false !== strrpos(haystack: $haystack, needle: $needle, offset: -\strlen(string: $haystack));
    }

    public static function escapeHtml($str): string
    {
        return htmlspecialchars(string: (string) $str, flags: \ENT_QUOTES | \ENT_SUBSTITUTE);
    }

    public static function sanitizeFileName($dangerousFilename): string
    {
        $dangerousCharacters = [' ', '"', "'", '&', '/', '\\', '?', '#'];

        // every forbidden character is replace by an underscore
        return str_replace(search: $dangerousCharacters, replace: '_', subject: (string) $dangerousFilename);
    }

    public static function random(int $length = 10): string
    {
        return substr(
            string: str_shuffle(
                string: str_repeat(
                    string: $x = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
                    times: (int) ceil(num: $length / \strlen(string: $x))
                )
            ),
            offset: 1,
            length: $length
        );
    }

    public static function htmlToString($str): string
    {
        $str = html_entity_decode(string: strip_tags(string: (string) $str), flags: \ENT_QUOTES);

        return iconv(from_encoding: 'UTF-8', to_encoding: 'UTF-8//IGNORE', string: $str);
    }

    public static function htmlToCsvText(?string $str): string
    {
        if (null === $str || '' === $str) {
            return '';
        }

        $str = str_replace(search: ["\r\n", "\r"], replace: "\n", subject: $str);
        $str = html_entity_decode(string: $str, flags: \ENT_QUOTES | \ENT_HTML5, encoding: 'UTF-8');
        $str = preg_replace_callback(pattern: '/<ol\b[^>]*>(.*?)<\/ol>/is', callback: static fn (array $matches) => self::formatHtmlList(html: $matches[1], ordered: true), subject: $str);
        $str = preg_replace_callback(pattern: '/<ul\b[^>]*>(.*?)<\/ul>/is', callback: static fn (array $matches) => self::formatHtmlList(html: $matches[1], ordered: false), subject: (string) $str);
        $str = preg_replace_callback(pattern: '/<li\b[^>]*>(.*?)<\/li>/is', callback: static fn (array $matches) => "\n- " . self::htmlListItemToText(html: $matches[1]), subject: (string) $str);
        $str = preg_replace(pattern: '/<br\s*\/?>/i', replacement: "\n", subject: (string) $str);
        $str = preg_replace(pattern: '/<\/(p|div|section|article|header|footer|h[1-6]|blockquote|pre|tr)>/i', replacement: "\n", subject: (string) $str);
        $str = preg_replace(pattern: '/<(p|div|section|article|header|footer|h[1-6]|blockquote|pre|tr)\b[^>]*>/i', replacement: "\n", subject: (string) $str);
        $str = html_entity_decode(string: strip_tags(string: (string) $str), flags: \ENT_QUOTES | \ENT_HTML5, encoding: 'UTF-8');
        $str = preg_replace(pattern: '/\x{00A0}/u', replacement: ' ', subject: $str);
        $str = preg_replace(pattern: '/[ \t]+/', replacement: ' ', subject: (string) $str);
        $str = preg_replace(pattern: '/ *\n */', replacement: "\n", subject: (string) $str);
        $str = preg_replace(pattern: "/\n{3,}/", replacement: "\n\n", subject: (string) $str);

        $text = iconv(from_encoding: 'UTF-8', to_encoding: 'UTF-8//IGNORE', string: trim(string: (string) $str));

        return false === $text ? '' : $text;
    }

    public static function unslug(string $slug): string
    {
        return ucfirst(string: str_replace(search: '-', replace: ' ', subject: $slug));
    }

    public static function camelCase(string $str, array $noStrip = []): string
    {
        // non-alpha and non-numeric characters become spaces
        $str = preg_replace(pattern: '/[^a-z0-9' . implode(separator: '', array: $noStrip) . ']+/i', replacement: ' ', subject: $str);
        $str = trim(string: (string) $str);
        // uppercase the first character of each word
        $str = ucwords(string: $str);
        $str = str_replace(search: ' ', replace: '', subject: $str);

        return lcfirst(string: $str);
    }

    public static function snakeCase(string $str): string
    {
        $separatorPattern = '/((?<=[^$])[A-Z0-9])/u';

        return strtolower(string: (string) preg_replace(pattern: $separatorPattern, replacement: '_$1', subject: $str));
    }

    public static function rgbToHex(string $r, string $g, string $b): string
    {
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    public static function cleanNewline($value)
    {
        return \is_bool(value: $value) ? $value : str_replace(search: "\n", replace: ' ', subject: $value ?? '');
    }

    public static function isJSON(string $value): bool
    {
        return \is_array(value: json_decode(json: $value, associative: true)) && \JSON_ERROR_NONE == json_last_error()
            ? true
            : false;
    }

    private static function formatHtmlList(string $html, bool $ordered): string
    {
        preg_match_all(pattern: '/<li\b[^>]*>(.*?)<\/li>/is', subject: $html, matches: $matches);

        $items = [];
        foreach ($matches[1] as $index => $item) {
            $text = self::htmlListItemToText(html: $item);
            if ('' === $text) {
                continue;
            }

            $items[] = ($ordered ? ($index + 1) . '. ' : '- ') . $text;
        }

        return $items ? "\n" . implode(separator: "\n", array: $items) . "\n" : '';
    }

    private static function htmlListItemToText(string $html): string
    {
        $html = preg_replace(pattern: '/<br\s*\/?>/i', replacement: "\n", subject: $html);
        $text = html_entity_decode(string: strip_tags(string: (string) $html), flags: \ENT_QUOTES | \ENT_HTML5, encoding: 'UTF-8');
        $text = preg_replace(pattern: '/\x{00A0}/u', replacement: ' ', subject: $text);
        $text = preg_replace(pattern: '/[ \t]+/', replacement: ' ', subject: (string) $text);
        $text = preg_replace(pattern: '/ *\n */', replacement: "\n", subject: (string) $text);

        return trim(string: (string) $text);
    }
}
