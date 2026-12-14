<?php

namespace Capco\AppBundle\Utils;

class Canonicalizer
{
    public static function canonicalizeString(?string $string): ?string
    {
        if (null === $string) {
            return null;
        }

        $encoding = mb_detect_encoding(string: $string, encodings: mb_detect_order(), strict: true);

        return $encoding
            ? mb_convert_case(string: $string, mode: \MB_CASE_LOWER, encoding: $encoding)
            : mb_convert_case(string: $string, mode: \MB_CASE_LOWER);
    }
}
